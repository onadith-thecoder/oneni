<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesRooms;
use Tests\TestCase;

class ApprovedEmailTest extends TestCase
{
    use RefreshDatabase, CreatesRooms;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_emails_are_normalised_and_duplicates_skipped(): void
    {
        $sup = User::factory()->role('supervisor')->create();
        $room = $this->makeRoom($sup);
        $url = "/api/rooms/{$room->id}/approved-emails";

        $this->asUser($sup)->postJson($url, ['emails' => ['Sam@Example.com ', 'sam@example.com', 'kim@example.com']])
            ->assertOk()->assertJsonPath('added', 2)->assertJsonPath('skipped', 0);
        $this->assertDatabaseHas('room_approved_emails', ['room_id' => $room->id, 'email' => 'sam@example.com']);

        $this->asUser($sup)->postJson($url, ['emails' => ['sam@example.com', 'new@example.com']])
            ->assertOk()->assertJsonPath('added', 1)->assertJsonPath('skipped', 1);
        $this->assertDatabaseCount('room_approved_emails', 3);
    }

    public function test_bad_input_is_rejected(): void
    {
        $sup = User::factory()->role('supervisor')->create();
        $room = $this->makeRoom($sup);
        $url = "/api/rooms/{$room->id}/approved-emails";

        $this->asUser($sup)->postJson($url, ['emails' => ['not-an-email']])->assertJsonValidationErrors('emails.0');
        $this->asUser($sup)->postJson($url, ['emails' => []])->assertJsonValidationErrors('emails');
        $this->asUser($sup)->postJson($url, ['emails' => array_map(fn ($i) => "u{$i}@example.com", range(1, 201))])
            ->assertJsonValidationErrors('emails');
    }

    public function test_only_the_owner_can_manage_the_list(): void
    {
        $sup = User::factory()->role('supervisor')->create();
        $otherSup = User::factory()->role('supervisor')->create();
        $student = User::factory()->role('student')->create();
        $room = $this->makeRoom($sup);
        $room->members()->attach($student->id);
        $url = "/api/rooms/{$room->id}/approved-emails";

        $this->asUser($otherSup)->postJson($url, ['emails' => ['a@example.com']])->assertNotFound();
        $this->asUser($otherSup)->getJson($url)->assertNotFound();
        $this->asUser($student)->getJson($url)->assertForbidden();
        $this->assertDatabaseCount('room_approved_emails', 0);
    }

    public function test_list_shows_who_has_joined(): void
    {
        $sup = User::factory()->role('supervisor')->create();
        $room = $this->makeRoom($sup);
        $sam = User::factory()->role('student')->create(['email' => 'sam@example.com']);
        $room->members()->attach($sam->id);
        $url = "/api/rooms/{$room->id}/approved-emails";

        $this->asUser($sup)->postJson($url, ['emails' => ['sam@example.com', 'kim@example.com']])->assertOk();
        $list = collect($this->asUser($sup)->getJson($url)->assertOk()->json('approved_emails'));

        $this->assertTrue($list->firstWhere('email', 'sam@example.com')['joined']);
        $this->assertFalse($list->firstWhere('email', 'kim@example.com')['joined']);
    }

    public function test_owner_can_remove_an_email_but_not_one_from_another_room(): void
    {
        $sup = User::factory()->role('supervisor')->create();
        $room1 = $this->makeRoom($sup);
        $room2 = $this->makeRoom($sup);
        $mine = $room1->approvedEmails()->create(['email' => 'a@example.com']);
        $theirs = $room2->approvedEmails()->create(['email' => 'b@example.com']);

        $this->asUser($sup)->deleteJson("/api/rooms/{$room1->id}/approved-emails/{$theirs->id}")->assertNotFound();
        $this->asUser($sup)->deleteJson("/api/rooms/{$room1->id}/approved-emails/{$mine->id}")->assertOk();

        $this->assertDatabaseMissing('room_approved_emails', ['id' => $mine->id]);
        $this->assertDatabaseHas('room_approved_emails', ['id' => $theirs->id]);
    }
}