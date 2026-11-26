<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesRooms;
use Tests\TestCase;

class RoomTest extends TestCase
{
    use RefreshDatabase, CreatesRooms;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function payload(array $over = []): array
    {
        return array_merge([
            'name' => 'Biology Research', 'institute' => 'Demo School',
            'batch' => '2026', 'class_name' => '12A', 'subject' => 'Biology',
        ], $over);
    }

    public function test_supervisor_creates_a_room_with_a_generated_code(): void
    {
        $sup = User::factory()->role('supervisor')->create();

        $res = $this->asUser($sup)->postJson('/api/rooms', $this->payload())
            ->assertCreated()->assertJsonPath('room.status', 'active');

        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{10}$/', $res->json('room.room_code'));
        $this->assertDatabaseHas('rooms', ['room_code' => $res->json('room.room_code'), 'supervisor_id' => $sup->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'room.created']);
    }

    public function test_client_cannot_choose_code_owner_or_status(): void
    {
        $sup = User::factory()->role('supervisor')->create();
        $other = User::factory()->role('supervisor')->create();

        $this->asUser($sup)->postJson('/api/rooms', $this->payload([
            'room_code' => 'HACKED', 'supervisor_id' => $other->id, 'status' => 'archived',
        ]))->assertCreated();

        $room = Room::first();
        $this->assertNotSame('HACKED', $room->room_code);
        $this->assertSame($sup->id, $room->supervisor_id);
        $this->assertSame('active', $room->status);
    }

    public function test_only_approved_supervisors_can_create_rooms(): void
    {
        foreach (['student', 'industry_expert'] as $role) {
            $this->asUser(User::factory()->role($role)->create())
                ->postJson('/api/rooms', $this->payload())->assertForbidden();
        }
        $pending = User::factory()->role('supervisor')->status('pending')->create();
        $this->asUser($pending)->postJson('/api/rooms', $this->payload())->assertForbidden();

        $this->assertDatabaseCount('rooms', 0);
    }

    public function test_room_validation(): void
    {
        $sup = User::factory()->role('supervisor')->create();

        $this->asUser($sup)->postJson('/api/rooms', [])
            ->assertJsonValidationErrors(['name', 'institute', 'batch', 'subject']);
    }

    public function test_supervisor_cannot_exceed_twenty_active_rooms(): void
    {
        $sup = User::factory()->role('supervisor')->create();
        for ($i = 0; $i < 20; $i++) {
            $this->makeRoom($sup);
        }

        $this->asUser($sup)->postJson('/api/rooms', $this->payload())->assertUnprocessable();
    }

    public function test_lists_show_only_own_or_joined_rooms(): void
    {
        $a = User::factory()->role('supervisor')->create();
        $b = User::factory()->role('supervisor')->create();
        $roomA = $this->makeRoom($a);
        $this->makeRoom($b);
        $student = User::factory()->role('student')->create();
        $roomA->members()->attach($student->id);

        $this->asUser($a)->getJson('/api/rooms')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $roomA->id);
        $this->asUser($student)->getJson('/api/rooms')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $roomA->id);
    }

    public function test_room_code_is_visible_to_the_owner_only(): void
    {
        $sup = User::factory()->role('supervisor')->create();
        $room = $this->makeRoom($sup);
        $student = User::factory()->role('student')->create();
        $room->members()->attach($student->id);

        $this->asUser($sup)->getJson("/api/rooms/{$room->id}")
            ->assertOk()->assertJsonPath('room.room_code', $room->room_code);
        $this->asUser($student)->getJson("/api/rooms/{$room->id}")
            ->assertOk()->assertJsonMissingPath('room.room_code');
    }

    public function test_outsiders_cannot_see_or_change_a_room(): void
    {
        $sup = User::factory()->role('supervisor')->create();
        $otherSup = User::factory()->role('supervisor')->create();
        $room = $this->makeRoom($sup);
        $member = User::factory()->role('student')->create();
        $room->members()->attach($member->id);
        $outsider = User::factory()->role('student')->create();

        $this->asUser($otherSup)->getJson("/api/rooms/{$room->id}")->assertNotFound();
        $this->asUser($outsider)->getJson("/api/rooms/{$room->id}")->assertNotFound();
        $this->asUser($otherSup)->putJson("/api/rooms/{$room->id}", $this->payload(['name' => 'Stolen']))->assertNotFound();
        $this->asUser($member)->putJson("/api/rooms/{$room->id}", $this->payload(['name' => 'Stolen']))->assertForbidden();

        $this->assertSame('Biology Research', $room->fresh()->name);
    }

    public function test_owner_updates_a_room_without_changing_its_code(): void
    {
        $sup = User::factory()->role('supervisor')->create();
        $room = $this->makeRoom($sup);
        $code = $room->room_code;

        $this->asUser($sup)->putJson("/api/rooms/{$room->id}", $this->payload(['name' => 'Chemistry Club']))
            ->assertOk()->assertJsonPath('room.name', 'Chemistry Club');

        $this->assertSame($code, $room->fresh()->room_code);
    }

    public function test_owner_can_archive_and_unarchive_but_others_cannot(): void
    {
        $sup = User::factory()->role('supervisor')->create();
        $otherSup = User::factory()->role('supervisor')->create();
        $room = $this->makeRoom($sup);

        $this->asUser($otherSup)->postJson("/api/rooms/{$room->id}/archive")->assertNotFound();
        $this->asUser($sup)->postJson("/api/rooms/{$room->id}/archive")->assertOk()->assertJsonPath('room.status', 'archived');
        $this->asUser($sup)->postJson("/api/rooms/{$room->id}/unarchive")->assertOk()->assertJsonPath('room.status', 'active');
    }
}