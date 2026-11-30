<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\RoomMember;
use App\Models\RoomResource;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesPosts;
use Tests\TestCase;

class ResourceTest extends TestCase
{
    use RefreshDatabase, CreatesPosts;

    private User $sup;
    private User $student;
    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(RoleSeeder::class);

        $this->sup = User::factory()->role('supervisor')->create();
        $this->student = User::factory()->role('student')->create();
        $this->room = $this->makeRoomFor($this->sup);
        $this->join($this->room, $this->student);
    }

    private function makeRoomFor(User $supervisor, string $status = 'active'): Room
    {
        return Room::forceCreate([
            'supervisor_id' => $supervisor->id, 'name' => 'Biology 12', 'institute' => 'Test School',
            'batch' => '2026', 'class_name' => '12A', 'subject' => 'Biology',
            'room_code' => strtoupper(Str::random(8)), 'status' => $status,
        ]);
    }

    private function join(Room $room, User $user): void
    {
        RoomMember::forceCreate(['room_id' => $room->id, 'user_id' => $user->id]);
    }

    private function fileResource(Room $room, string $title = 'Old notes'): RoomResource
    {
        $path = "room-resources/{$room->id}/".Str::uuid().'.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 test');

        return RoomResource::forceCreate([
            'room_id' => $room->id, 'uploaded_by' => $this->sup->id,
            'title' => $title, 'type' => 'file', 'url_or_path' => $path,
        ]);
    }

    private function upload(array $fields): \Illuminate\Testing\TestResponse
    {
        return $this->post("/api/rooms/{$this->room->id}/resources", $fields, ['Accept' => 'application/json']);
    }

    public function test_supervisor_adds_a_link_and_a_file_and_members_read_them(): void
    {
        $this->asUser($this->sup);

        $this->postJson("/api/rooms/{$this->room->id}/resources", [
            'title' => 'Reading list', 'type' => 'link', 'url' => 'https://example.com/guide',
        ])->assertCreated()->assertJsonPath('resource.type', 'link')->assertJsonPath('resource.url', 'https://example.com/guide');

        $this->upload([
            'title' => 'Lecture notes', 'type' => 'file',
            'file' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
        ])->assertCreated()->assertJsonPath('resource.type', 'file')->assertJsonPath('resource.url', null);

        $this->assertDatabaseHas('audit_logs', ['action' => 'resource.added']);
        $path = RoomResource::where('type', 'file')->value('url_or_path');
        Storage::disk('local')->assertExists($path);
        $this->assertStringStartsWith("room-resources/{$this->room->id}/", $path);
        $this->assertStringNotContainsString('notes', $path); // the client's file name is never used

        $res = $this->asUser($this->student)->getJson("/api/rooms/{$this->room->id}/resources")
            ->assertOk()->assertJsonCount(2, 'resources');
        $this->assertStringNotContainsString('room-resources/', $res->getContent()); // no storage path leaks

        $file = collect($res->json('resources'))->firstWhere('type', 'file');
        $this->assertNotNull($file['download_url']);
    }

    public function test_file_downloads_use_short_signed_links(): void
    {
        $resource = $this->fileResource($this->room);

        $list = $this->asUser($this->student)->getJson("/api/rooms/{$this->room->id}/resources")->assertOk();
        $url = $list->json('resources.0.download_url');
        $this->assertSame($resource->id, $list->json('resources.0.id'));

        $download = $this->get($url)->assertOk();
        $this->assertStringContainsString('attachment', $download->headers->get('content-disposition'));
        $this->assertSame('nosniff', $download->headers->get('x-content-type-options'));

        $this->get($url.'x')->assertForbidden();                    // tampered
        $this->get("/api/files/room-resources/{$resource->id}")->assertForbidden(); // unsigned

        $this->travel(11)->minutes();
        $this->get($url)->assertForbidden();                        // expired
    }

    public function test_resource_validation(): void
    {
        $this->asUser($this->sup);
        $base = "/api/rooms/{$this->room->id}/resources";

        $this->postJson($base, [])->assertJsonValidationErrors(['title', 'type']);
        $this->postJson($base, ['title' => 'Bad', 'type' => 'video'])->assertJsonValidationErrors('type');
        $this->postJson($base, ['title' => '<b>Hi</b> there', 'type' => 'link', 'url' => 'https://example.com'])->assertJsonValidationErrors('title');

        // links must be https
        $this->postJson($base, ['title' => 'Plain http', 'type' => 'link', 'url' => 'http://example.com'])->assertJsonValidationErrors('url');
        $this->postJson($base, ['title' => 'Script link', 'type' => 'link', 'url' => 'javascript:alert(1)'])->assertJsonValidationErrors('url');
        $this->postJson($base, ['title' => 'No link', 'type' => 'link'])->assertJsonValidationErrors('url');

        // files: type and size
        $this->upload(['title' => 'No file', 'type' => 'file'])->assertJsonValidationErrors('file');
        $this->upload(['title' => 'Script', 'type' => 'file',
            'file' => UploadedFile::fake()->create('evil.php', 10, 'application/x-php')])->assertJsonValidationErrors('file');
        $this->upload(['title' => 'Too big', 'type' => 'file',
            'file' => UploadedFile::fake()->create('big.pdf', 10241, 'application/pdf')])->assertJsonValidationErrors('file');

        $this->assertDatabaseCount('resources', 0);
    }

    public function test_only_the_owning_supervisor_manages_resources(): void
    {
        $data = ['title' => 'Reading list', 'type' => 'link', 'url' => 'https://example.com/guide'];
        $base = "/api/rooms/{$this->room->id}/resources";

        $this->postJson($base, $data)->assertUnauthorized();
        $this->asUser($this->student)->postJson($base, $data)->assertForbidden();
        $this->asUser(User::factory()->role('industry_expert')->create())->postJson($base, $data)->assertForbidden();
        $this->asUser(User::factory()->role('supervisor')->create())->postJson($base, $data)->assertNotFound(); // another supervisor

        $this->assertDatabaseCount('resources', 0);
    }

    public function test_outsiders_cannot_see_the_resources_of_a_room(): void
    {
        $this->fileResource($this->room);
        $outsider = User::factory()->role('student')->create();

        $this->getJson("/api/rooms/{$this->room->id}/resources")->assertUnauthorized();
        $this->asUser($outsider)->getJson("/api/rooms/{$this->room->id}/resources")->assertNotFound();
        $this->asUser(User::factory()->role('industry_expert')->create())
            ->getJson("/api/rooms/{$this->room->id}/resources")->assertForbidden();
        $this->asUser(User::factory()->role('supervisor')->create())
            ->getJson("/api/rooms/{$this->room->id}/resources")->assertNotFound();
    }

    public function test_the_supervisor_removes_a_resource_and_its_file(): void
    {
        $resource = $this->fileResource($this->room);
        $path = $resource->url_or_path;

        $this->asUser($this->student)->deleteJson("/api/rooms/{$this->room->id}/resources/{$resource->id}")->assertForbidden();
        Storage::disk('local')->assertExists($path);

        $other = $this->makeRoomFor($this->sup);
        $this->asUser($this->sup)->deleteJson("/api/rooms/{$other->id}/resources/{$resource->id}")->assertNotFound(); // wrong room

        $this->asUser($this->sup)->deleteJson("/api/rooms/{$this->room->id}/resources/{$resource->id}")->assertOk();
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseCount('resources', 0);
        $this->assertDatabaseHas('audit_logs', ['action' => 'resource.deleted']);
    }

    public function test_a_room_holds_at_most_one_hundred_resources(): void
    {
        for ($i = 0; $i < 100; $i++) {
            RoomResource::forceCreate([
                'room_id' => $this->room->id, 'uploaded_by' => $this->sup->id,
                'title' => "Link $i", 'type' => 'link', 'url_or_path' => 'https://example.com/'.$i,
            ]);
        }

        $this->asUser($this->sup)->postJson("/api/rooms/{$this->room->id}/resources", [
            'title' => 'One too many', 'type' => 'link', 'url' => 'https://example.com/extra',
        ])->assertUnprocessable();
    }
}