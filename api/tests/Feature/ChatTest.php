<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\RoomMember;
use App\Models\RoomMessage;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesPosts;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase, CreatesPosts;

    private User $admin;
    private User $sup;
    private User $s1;
    private User $s2;
    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->admin = User::factory()->role('admin')->create();
        $this->sup = User::factory()->role('supervisor')->create();
        $this->s1 = User::factory()->role('student')->create();
        $this->s2 = User::factory()->role('student')->create();
        $this->room = $this->makeRoomFor($this->sup);
        $this->join($this->room, $this->s1);
        $this->join($this->room, $this->s2);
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

    private function say(Room $room, User $user, string $text = 'Hello everyone'): RoomMessage
    {
        return RoomMessage::forceCreate(['room_id' => $room->id, 'user_id' => $user->id, 'message' => $text, 'sent_at' => now()]);
    }

    public function test_members_and_the_supervisor_chat(): void
    {
        $url = "/api/rooms/{$this->room->id}/messages";

        $this->asUser($this->s1)->postJson($url, ['message' => 'Hello from a student'])
            ->assertCreated()
            ->assertJsonPath('message.message', 'Hello from a student')
            ->assertJsonPath('message.mine', true)
            ->assertJsonPath('message.user.role', 'student');
        $this->asUser($this->sup)->postJson($url, ['message' => 'Welcome, class'])
            ->assertCreated()->assertJsonPath('message.user.role', 'supervisor');

        $res = $this->asUser($this->s2)->getJson($url)->assertOk()
            ->assertJsonPath('room_status', 'active')
            ->assertJsonCount(2, 'messages')
            ->assertJsonPath('messages.0.message', 'Hello from a student') // oldest first
            ->assertJsonPath('messages.0.mine', false)
            ->assertJsonPath('messages.0.user.display_name', $this->s1->display_name);

        foreach ([$this->s1, $this->s2, $this->sup] as $user) {
            $this->assertStringNotContainsString($user->email, $res->getContent()); // no emails in the chat
        }
        $this->assertDatabaseHas('room_messages', ['room_id' => $this->room->id, 'user_id' => $this->s1->id]);
    }

    public function test_the_client_cannot_choose_the_author_or_the_room(): void
    {
        $other = $this->makeRoomFor($this->sup);

        $this->asUser($this->s1)->postJson("/api/rooms/{$this->room->id}/messages", [
            'message' => 'Hi', 'user_id' => $this->s2->id, 'room_id' => $other->id,
        ])->assertCreated();

        $this->assertDatabaseHas('room_messages', ['room_id' => $this->room->id, 'user_id' => $this->s1->id]);
        $this->assertDatabaseMissing('room_messages', ['room_id' => $other->id]);
    }

    public function test_outsiders_and_wrong_roles_are_kept_out(): void
    {
        $url = "/api/rooms/{$this->room->id}/messages";
        $outsider = User::factory()->role('student')->create();
        $otherSup = User::factory()->role('supervisor')->create();

        $this->getJson($url)->assertUnauthorized();
        $this->asUser($outsider)->getJson($url)->assertNotFound();
        $this->asUser($outsider)->postJson($url, ['message' => 'Hi'])->assertNotFound();
        $this->asUser($otherSup)->getJson($url)->assertNotFound();
        $this->asUser($otherSup)->postJson($url, ['message' => 'Hi'])->assertNotFound();
        $this->asUser(User::factory()->role('industry_expert')->create())->getJson($url)->assertForbidden();
        $this->asUser($this->admin)->getJson($url)->assertForbidden();

        $this->assertDatabaseCount('room_messages', 0);
    }

    public function test_a_removed_member_loses_the_chat(): void
    {
        RoomMember::where('room_id', $this->room->id)->where('user_id', $this->s2->id)->delete();

        $this->asUser($this->s2)->getJson("/api/rooms/{$this->room->id}/messages")->assertNotFound();
        $this->asUser($this->s2)->postJson("/api/rooms/{$this->room->id}/messages", ['message' => 'Hi'])->assertNotFound();
    }

    public function test_message_validation(): void
    {
        $this->asUser($this->s1);
        $url = "/api/rooms/{$this->room->id}/messages";

        $this->postJson($url, [])->assertJsonValidationErrors('message');
        $this->postJson($url, ['message' => '   '])->assertJsonValidationErrors('message');
        $this->postJson($url, ['message' => str_repeat('a', 1001)])->assertJsonValidationErrors('message');
        $this->postJson($url, ['message' => '<script>alert(1)</script>'])->assertJsonValidationErrors('message');
        $this->postJson($url, ['message' => ['x']])->assertJsonValidationErrors('message');

        $this->assertDatabaseCount('room_messages', 0);
    }

    public function test_an_archived_room_is_read_only(): void
    {
        $this->say($this->room, $this->s1, 'Before archiving');
        $this->room->forceFill(['status' => 'archived'])->save();

        $this->asUser($this->s1)->getJson("/api/rooms/{$this->room->id}/messages")
            ->assertOk()->assertJsonPath('room_status', 'archived')->assertJsonCount(1, 'messages');
        $this->asUser($this->s1)->postJson("/api/rooms/{$this->room->id}/messages", ['message' => 'Too late'])->assertForbidden();
        $this->asUser($this->sup)->postJson("/api/rooms/{$this->room->id}/messages", ['message' => 'Too late'])->assertForbidden();
    }

    public function test_polling_returns_only_new_messages(): void
    {
        $first = $this->say($this->room, $this->s1, 'one');
        $this->say($this->room, $this->s2, 'two');
        $third = $this->say($this->room, $this->s1, 'three');
        $url = "/api/rooms/{$this->room->id}/messages";

        $this->asUser($this->s1);

        $this->getJson("$url?after_id={$first->id}")->assertOk()
            ->assertJsonCount(2, 'messages')
            ->assertJsonPath('messages.0.message', 'two')
            ->assertJsonPath('messages.1.message', 'three');

        $this->getJson("$url?after_id={$third->id}")->assertOk()->assertJsonCount(0, 'messages'); // nothing new

        $this->getJson("$url?before_id={$third->id}")->assertOk()
            ->assertJsonCount(2, 'messages')
            ->assertJsonPath('messages.0.message', 'one');

        $this->getJson("$url?after_id=abc")->assertJsonValidationErrors('after_id');
    }

    public function test_the_page_size_is_capped(): void
    {
        for ($i = 0; $i < 120; $i++) {
            $this->say($this->room, $this->s1, "m$i");
        }
        $url = "/api/rooms/{$this->room->id}/messages";

        $this->asUser($this->s1)->getJson($url)->assertJsonCount(50, 'messages')->assertJsonPath('messages.49.message', 'm119');
        $this->getJson("$url?limit=500")->assertJsonCount(100, 'messages');
        $this->getJson("$url?limit=3")->assertJsonCount(3, 'messages');
    }

    public function test_who_can_delete_messages(): void
    {
        $mine = $this->say($this->room, $this->s1, 'my message');
        $theirs = $this->say($this->room, $this->s2, 'their message');
        $base = "/api/rooms/{$this->room->id}/messages";

        // a student can delete only their own message
        $this->asUser($this->s1)->deleteJson("$base/{$theirs->id}")->assertForbidden();
        $this->asUser($this->s1)->deleteJson("$base/{$mine->id}")->assertOk();
        $this->assertDatabaseMissing('room_messages', ['id' => $mine->id]);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'message.removed']); // self-delete is not a moderation action

        // an outsider and another supervisor see nothing
        $this->asUser(User::factory()->role('student')->create())->deleteJson("$base/{$theirs->id}")->assertNotFound();
        $this->asUser(User::factory()->role('supervisor')->create())->deleteJson("$base/{$theirs->id}")->assertNotFound();

        // the room's supervisor can delete anyone's message, and it is audited
        $this->asUser($this->sup)->deleteJson("$base/{$theirs->id}")->assertOk();
        $this->assertDatabaseMissing('room_messages', ['id' => $theirs->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'message.removed']);
    }

    public function test_a_message_of_another_room_is_not_reachable_through_this_room(): void
    {
        $other = $this->makeRoomFor($this->sup);
        $this->join($other, $this->s1);
        $elsewhere = $this->say($other, $this->s1, 'in the other room');

        $this->asUser($this->sup)->deleteJson("/api/rooms/{$this->room->id}/messages/{$elsewhere->id}")->assertNotFound();
        $this->assertDatabaseHas('room_messages', ['id' => $elsewhere->id]);
    }

    public function test_admin_removes_any_message(): void
    {
        $message = $this->say($this->room, $this->s1, 'bad message');

        $this->asUser($this->s1)->deleteJson("/api/admin/messages/{$message->id}")->assertForbidden();
        $this->asUser($this->sup)->deleteJson("/api/admin/messages/{$message->id}")->assertForbidden();

        $this->asUser($this->admin)->deleteJson("/api/admin/messages/{$message->id}", ['reason' => 'Rude language'])->assertOk();
        $this->assertDatabaseMissing('room_messages', ['id' => $message->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'message.removed']);

        $this->asUser($this->admin)->deleteJson('/api/admin/messages/999999')->assertNotFound();
    }

    public function test_sending_is_throttled(): void
    {
        $this->asUser($this->s1);

        for ($i = 0; $i < 30; $i++) {
            $this->postJson("/api/rooms/{$this->room->id}/messages", ['message' => "m$i"])->assertCreated();
        }

        $this->postJson("/api/rooms/{$this->room->id}/messages", ['message' => 'one too many'])->assertStatus(429);
    }
}