<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesRooms;
use Tests\TestCase;

class JoinRoomTest extends TestCase
{
    use RefreshDatabase, CreatesRooms;

    private User $sup;
    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->sup = User::factory()->role('supervisor')->create();
        $this->room = $this->makeRoom($this->sup);
        $this->room->approvedEmails()->create(['email' => 'sam@example.com']);
    }

    private function sam(array $state = []): User
    {
        return User::factory()->role('student')->create(array_merge(['email' => 'sam@example.com'], $state));
    }

    private function join(User $user, ?string $code = null)
    {
        return $this->asUser($user)->postJson('/api/rooms/join', ['room_code' => $code ?? $this->room->room_code]);
    }

    public function test_listed_student_joins(): void
    {
        $sam = $this->sam();

        $this->join($sam)->assertOk()->assertJsonPath('room.id', $this->room->id);

        $this->assertDatabaseHas('room_members', ['room_id' => $this->room->id, 'user_id' => $sam->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'room.joined']);
    }

    public function test_code_is_case_insensitive(): void
    {
        $this->join($this->sam(), strtolower($this->room->room_code))->assertOk();
    }

    public function test_all_failures_return_the_same_message(): void
    {
        $stranger = User::factory()->role('student')->create(['email' => 'stranger@example.com']);

        $notListed = $this->join($stranger)->assertUnprocessable();
        $unknown = $this->join($stranger, 'ZZZZZZZZZZ')->assertUnprocessable();

        $this->assertSame($notListed->json('message'), $unknown->json('message'));
        $this->assertDatabaseCount('room_members', 0);
    }

    public function test_archived_rooms_cannot_be_joined(): void
    {
        $this->room->forceFill(['status' => 'archived'])->save();

        $this->join($this->sam())->assertUnprocessable();
        $this->assertDatabaseCount('room_members', 0);
    }

    public function test_joining_twice_is_harmless(): void
    {
        $sam = $this->sam();

        $this->join($sam)->assertOk();
        $this->join($sam)->assertOk();

        $this->assertDatabaseCount('room_members', 1);
    }

    public function test_only_approved_verified_students_can_join(): void
    {
        $this->join(User::factory()->role('supervisor')->create())->assertForbidden();
        $this->join(User::factory()->role('industry_expert')->create())->assertForbidden();

        $pending = $this->sam(['account_status' => 'pending']);
        $this->join($pending)->assertForbidden();

        $unverified = User::factory()->role('student')->unverified()->create(['email' => 'unverified@example.com']);
        $this->join($unverified)->assertForbidden()->assertJsonPath('code', 'email_not_verified');
    }

    public function test_join_attempts_are_throttled(): void
    {
        $sam = $this->sam();

        for ($i = 0; $i < 10; $i++) {
            $this->join($sam, 'WRONGCODE1')->assertUnprocessable();
        }

        $this->join($sam, 'WRONGCODE1')->assertStatus(429);
    }

    public function test_removed_member_loses_access_and_cannot_rejoin(): void
    {
        $sam = $this->sam();
        $this->join($sam)->assertOk();

        $this->asUser($this->sup)->deleteJson("/api/rooms/{$this->room->id}/members/{$sam->id}")->assertOk();

        $this->assertDatabaseMissing('room_members', ['user_id' => $sam->id]);
        $this->assertDatabaseMissing('room_approved_emails', ['email' => 'sam@example.com']);
        $this->join($sam)->assertUnprocessable();
        $this->asUser($sam)->getJson("/api/rooms/{$this->room->id}")->assertNotFound();
    }

    public function test_only_the_owner_can_remove_members(): void
    {
        $sam = $this->sam();
        $this->join($sam)->assertOk();
        $otherSup = User::factory()->role('supervisor')->create();

        $this->asUser($sam)->deleteJson("/api/rooms/{$this->room->id}/members/{$sam->id}")->assertForbidden();
        $this->asUser($otherSup)->deleteJson("/api/rooms/{$this->room->id}/members/{$sam->id}")->assertNotFound();

        $this->assertDatabaseCount('room_members', 1);
    }

    public function test_member_list_hides_emails_from_students(): void
    {
        $sam = $this->sam();
        $this->room->members()->attach($sam->id);
        $url = "/api/rooms/{$this->room->id}/members";

        $this->asUser($this->sup)->getJson($url)->assertOk()->assertJsonPath('data.0.email', 'sam@example.com');
        $this->asUser($sam)->getJson($url)->assertOk()->assertJsonMissingPath('data.0.email');
    }
}