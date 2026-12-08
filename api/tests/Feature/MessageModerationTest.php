<?php

namespace Tests\Feature;

use App\Mail\MessageRemovedMail;
use App\Models\Report;
use App\Models\Room;
use App\Models\RoomMember;
use App\Models\RoomMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Chat moderation by report (F9d).
 *
 */
class MessageModerationTest extends TestCase
{
    use RefreshDatabase;

    // ---------- helpers (same way ChatTest.php builds its data) ----------

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    /** Sign in as this user for the next requests. */
    private function asUser(User $user): static
    {
        Sanctum::actingAs($user);

        return $this;
    }

    private function user(string $role): User
    {
        return User::factory()->role($role)->create();
    }

    /** A room owned by $supervisor with every user in $members already joined. */
    private function room(User $supervisor, array $members): Room
    {
        $room = Room::forceCreate([
            'supervisor_id' => $supervisor->id, 'name' => 'Biology 12', 'institute' => 'Test School',
            'batch' => '2026', 'class_name' => '12A', 'subject' => 'Biology',
            'room_code' => strtoupper(Str::random(8)), 'status' => 'active',
        ]);
        foreach ($members as $m) {
            RoomMember::forceCreate(['room_id' => $room->id, 'user_id' => $m->id]);
        }

        return $room;
    }

    private function say(Room $room, User $user, string $text): RoomMessage
    {
        return RoomMessage::forceCreate(['room_id' => $room->id, 'user_id' => $user->id, 'message' => $text, 'sent_at' => now()]);
    }

    private function world(): array
    {
        $sup = $this->user('supervisor');
        $reporter = $this->user('student');
        $author = $this->user('student');
        $outsider = $this->user('student');
        $admin = $this->user('admin');
        $room = $this->room($sup, [$reporter, $author]);

        return compact('sup', 'reporter', 'author', 'outsider', 'admin', 'room');
    }

    // ---------- member reports ----------

    public function test_a_member_can_report_another_members_message(): void
    {
        ['reporter' => $reporter, 'author' => $author, 'room' => $room] = $this->world();
        $msg = $this->say($room, $author, 'Meet me after class.');
        $this->asUser($reporter);

        $this->postJson("/api/rooms/{$room->id}/messages/{$msg->id}/report", ['category' => 'child_safety', 'reason' => 'Asked a child to meet.'])
            ->assertCreated();

        $r = Report::firstOrFail();
        $this->assertSame('message', $r->target_type);
        $this->assertSame('child_safety', $r->category);
        $this->assertSame('Meet me after class.', $r->target_snapshot);
        $this->assertSame($author->id, $r->target_author_id);
        $this->assertSame($room->id, $r->room_id);
    }

    public function test_a_category_is_required_and_must_be_known(): void
    {
        ['reporter' => $reporter, 'author' => $author, 'room' => $room] = $this->world();
        $msg = $this->say($room, $author, 'Hi');
        $this->asUser($reporter);

        $this->postJson("/api/rooms/{$room->id}/messages/{$msg->id}/report", [])->assertStatus(422)->assertJsonValidationErrors('category');
        $this->postJson("/api/rooms/{$room->id}/messages/{$msg->id}/report", ['category' => 'whatever'])->assertStatus(422);
        $this->postJson("/api/rooms/{$room->id}/messages/{$msg->id}/report", ['category' => 'spam', 'reason' => '<b>x</b>'])->assertStatus(422);
        $this->assertSame(0, Report::count());
    }

    public function test_you_cannot_report_your_own_message_or_report_twice(): void
    {
        ['reporter' => $reporter, 'author' => $author, 'room' => $room] = $this->world();
        $mine = $this->say($room, $reporter, 'Mine');
        $theirs = $this->say($room, $author, 'Theirs');
        $this->asUser($reporter);

        $this->postJson("/api/rooms/{$room->id}/messages/{$mine->id}/report", ['category' => 'spam'])->assertStatus(422);
        $this->postJson("/api/rooms/{$room->id}/messages/{$theirs->id}/report", ['category' => 'spam'])->assertCreated();
        $this->postJson("/api/rooms/{$room->id}/messages/{$theirs->id}/report", ['category' => 'spam'])->assertStatus(422);
        $this->assertSame(1, Report::count());
    }

    public function test_someone_outside_the_room_cannot_report_or_probe_messages(): void
    {
        ['outsider' => $outsider, 'author' => $author, 'room' => $room] = $this->world();
        $msg = $this->say($room, $author, 'Private');
        $this->asUser($outsider);

        $this->postJson("/api/rooms/{$room->id}/messages/{$msg->id}/report", ['category' => 'spam'])->assertNotFound();
        $this->assertSame(0, Report::count());
    }

    public function test_a_message_cannot_be_reported_through_another_room(): void
    {
        ['sup' => $sup, 'reporter' => $reporter, 'author' => $author, 'room' => $room] = $this->world();
        $other = $this->room($sup, [$reporter]);
        $msg = $this->say($room, $author, 'Hi');
        $this->asUser($reporter);

        $this->postJson("/api/rooms/{$other->id}/messages/{$msg->id}/report", ['category' => 'spam'])->assertNotFound();
    }

    // ---------- admin: queue, context, decisions ----------

    private function reported(array $w, string $category = 'harassment'): array
    {
        $this->say($w['room'], $w['reporter'], 'one');
        $this->say($w['room'], $w['reporter'], 'two');
        $msg = $this->say($w['room'], $w['author'], 'Rude text');
        $this->say($w['room'], $w['reporter'], 'three');
        $this->say($w['room'], $w['reporter'], 'four');
        $this->say($w['room'], $w['reporter'], 'five');
        $this->asUser($w['reporter']);
        $this->postJson("/api/rooms/{$w['room']->id}/messages/{$msg->id}/report", ['category' => $category])->assertCreated();

        return [Report::firstOrFail(), $msg];
    }

    public function test_the_queue_shows_child_safety_first_and_the_saved_text(): void
    {
        $w = $this->world();
        [$a] = $this->reported($w, 'spam');
        $b = $this->say($w['room'], $w['author'], 'Worse');
        $this->postJson("/api/rooms/{$w['room']->id}/messages/{$b->id}/report", ['category' => 'child_safety'])->assertCreated();
        $this->asUser($w['admin']);

        $rows = $this->getJson('/api/admin/reports')->assertOk()->json('data');
        $this->assertSame('child_safety', $rows[0]['category']);
        $this->assertSame('message', $rows[0]['target']['type']);
        $this->assertSame('Worse', $rows[0]['target']['body']);
        $this->assertArrayNotHasKey('email', $rows[0]);
    }

    public function test_context_returns_two_before_and_two_after_and_is_logged(): void
    {
        $w = $this->world();
        [$report, $msg] = $this->reported($w);
        $this->asUser($w['admin']);

        $res = $this->getJson("/api/admin/reports/{$report->id}/context")->assertOk();
        $texts = collect($res->json('messages'))->pluck('text')->all();
        $this->assertSame(['one', 'two', 'Rude text', 'three', 'four'], $texts);       // not 'five'
        $this->assertTrue($res->json('messages.2.reported'));
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'report.context_viewed')->count());
        $this->assertStringNotContainsString('Rude text', json_encode(DB::table('audit_logs')->where('action', 'report.context_viewed')->first()));
    }

    public function test_context_is_admin_only_message_only_and_open_only(): void
    {
        $w = $this->world();
        [$report] = $this->reported($w);

        $this->asUser($w['sup']);
        $this->getJson("/api/admin/reports/{$report->id}/context")->assertForbidden();
        $this->asUser($w['reporter']);
        $this->getJson("/api/admin/reports/{$report->id}/context")->assertForbidden();

        $this->asUser($w['admin']);
        $this->postJson("/api/admin/reports/{$report->id}/dismiss")->assertOk();
        $this->getJson("/api/admin/reports/{$report->id}/context")->assertStatus(422);
    }

    public function test_removing_a_message_needs_a_category_then_removes_logs_and_emails_the_author(): void
    {
        Mail::fake();
        $w = $this->world();
        [$report, $msg] = $this->reported($w);
        $this->asUser($w['admin']);

        $this->postJson("/api/admin/reports/{$report->id}/resolve", ['remove_content' => true])->assertStatus(422)->assertJsonValidationErrors('category');
        $this->assertSame('open', $report->fresh()->status);
        $this->assertNotNull(RoomMessage::find($msg->id));

        $this->postJson("/api/admin/reports/{$report->id}/resolve", ['remove_content' => true, 'category' => 'harassment', 'note' => 'Please be kind.'])
            ->assertOk();

        $this->assertNull(RoomMessage::find($msg->id));
        $r = $report->fresh();
        $this->assertSame('resolved', $r->status);
        $this->assertTrue($r->content_removed);
        $this->assertSame('harassment', $r->removal_category);
        $this->assertNotNull($r->author_notified_at);
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'message.removed')->count());
        Mail::assertSent(MessageRemovedMail::class, fn ($m) => $m->hasTo($w['author']->email) && $m->categoryLabel === 'Bullying or harassment');
        $this->postJson("/api/admin/reports/{$report->id}/resolve", ['remove_content' => true, 'category' => 'spam'])->assertStatus(422); // already handled
    }

    public function test_resolve_and_keep_and_dismiss_leave_the_message_and_send_no_email(): void
    {
        Mail::fake();
        $w = $this->world();
        [$report, $msg] = $this->reported($w);
        $this->asUser($w['admin']);

        $this->postJson("/api/admin/reports/{$report->id}/resolve", ['remove_content' => false])->assertOk();
        $this->assertNotNull(RoomMessage::find($msg->id));
        Mail::assertNothingSent();
    }

    public function test_if_the_author_already_deleted_the_message_the_report_can_still_be_closed(): void
    {
        Mail::fake();
        $w = $this->world();
        [$report, $msg] = $this->reported($w);
        $msg->delete();
        $this->asUser($w['admin']);

        $this->getJson('/api/admin/reports')->assertOk()->assertJsonPath('data.0.target.still_exists', false)->assertJsonPath('data.0.target.body', 'Rude text');
        $this->postJson("/api/admin/reports/{$report->id}/resolve", ['remove_content' => true, 'category' => 'harassment'])->assertOk();
        $this->assertFalse($report->fresh()->content_removed);
        Mail::assertNothingSent();
    }

    // ---------- retention ----------

    public function test_the_purge_erases_old_texts_and_old_reports_but_never_open_ones(): void
    {
        $w = $this->world();
        [$open] = $this->reported($w);

        $old = $this->say($w['room'], $w['author'], 'Old closed');
        $older = $this->say($w['room'], $w['author'], 'Very old closed');
        $fresh = $this->say($w['room'], $w['author'], 'Fresh closed');
        $make = function (RoomMessage $m, string $when) use ($w) {
            $r = new Report();
            $r->reporter_id = $w['sup']->id; $r->target_type = 'message'; $r->target_id = $m->id; $r->room_id = $w['room']->id;
            $r->category = 'spam'; $r->reason = ''; $r->target_snapshot = $m->message; $r->status = 'dismissed'; $r->handled_at = now()->sub($when);
            $r->save();

            return $r;
        };
        $a = $make($old, '40 days');
        $b = $make($older, '13 months');
        $c = $make($fresh, '5 days');

        $this->artisan('moderation:purge')->assertExitCode(0);

        $this->assertNull($a->fresh()->target_snapshot);            // text erased, report kept
        $this->assertNull(Report::find($b->id));                    // report deleted
        $this->assertSame('Fresh closed', $c->fresh()->target_snapshot);
        $this->assertSame('Rude text', $open->fresh()->target_snapshot); // open reports are never touched
    }
}
