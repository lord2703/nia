<?php

namespace Tests\Feature;

use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\NullSessionHandler;
use Tests\TestCase;

// Clicking a notification marks only that one read; "Mark all read" marks them all; nobody can touch someone else's.
class NotificationReadTest extends TestCase
{
    use RefreshDatabase;

    private function notify(string $role, ?int $userId = null): Notification
    {
        return Notification::create([
            'type' => 'info', 'title' => 'T', 'message' => 'M', 'link' => 'x',
            'for_role' => $role, 'for_user_id' => $userId, 'is_read' => 0, 'created_at' => now(),
        ]);
    }

    private function unreadCount(string $url): int
    {
        return $this->getJson($url)->assertOk()->json('unread_count');
    }

    public function test_admin_marks_one_or_all(): void
    {
        $this->actingAsStaff('admin');
        [$a, $b, $c] = [$this->notify('admin'), $this->notify('admin'), $this->notify('admin')];
        $this->assertSame(3, $this->unreadCount('/admin/ajax/get-notifications'));

        $this->post('/admin/ajax/mark-notifications-read', ['ids' => (string) $b->id])->assertOk();
        $this->assertSame(2, $this->unreadCount('/admin/ajax/get-notifications'));
        $this->assertSame(1, $b->fresh()->is_read);
        $this->assertSame(0, $a->fresh()->is_read);
        $this->assertSame(0, $c->fresh()->is_read);

        // The same one again changes nothing.
        $this->post('/admin/ajax/mark-notifications-read', ['ids' => (string) $b->id])->assertOk();
        $this->assertSame(2, $this->unreadCount('/admin/ajax/get-notifications'));

        // Nonsense marks nothing, rather than everything.
        $this->post('/admin/ajax/mark-notifications-read', ['ids' => 'abc'])->assertOk();
        $this->assertSame(2, $this->unreadCount('/admin/ajax/get-notifications'));

        $this->post('/admin/ajax/mark-notifications-read')->assertOk();
        $this->assertSame(0, $this->unreadCount('/admin/ajax/get-notifications'));
    }

    public function test_collector_marks_one_or_all_and_only_their_own(): void
    {
        $me = $this->actingAsStaff('collector');
        $mine = $this->notify('collector', $me->id);
        $mine2 = $this->notify('collector', $me->id);
        $forOther = $this->notify('collector', $me->id + 1000);
        $forAdmin = $this->notify('admin');
        $this->assertSame(2, $this->unreadCount('/collector/ajax/get-notifications'));

        $this->post('/collector/ajax/mark-notifications-read', ['ids' => "{$mine->id},{$forOther->id},{$forAdmin->id}"])->assertOk();
        $this->assertSame(1, $mine->fresh()->is_read);
        $this->assertSame(0, $mine2->fresh()->is_read);
        $this->assertSame(0, $forOther->fresh()->is_read);
        $this->assertSame(0, $forAdmin->fresh()->is_read);

        $this->post('/collector/ajax/mark-notifications-read')->assertOk();
        $this->assertSame(0, $this->unreadCount('/collector/ajax/get-notifications'));
        $this->assertSame(0, $forOther->fresh()->is_read);
        $this->assertSame(0, $forAdmin->fresh()->is_read);
    }

    public function test_polling_leaves_the_session_alone(): void
    {
        $this->actingAsStaff('admin');

        // The first poll on a page saves once, so polling keeps an open page's session from expiring.
        $this->getJson('/admin/ajax/get-notifications')->assertOk();
        $savedAt = session('poll_saved_at');
        $this->assertNotNull($savedAt);
        $this->assertNotInstanceOf(NullSessionHandler::class, session()->driver()->getHandler());

        // Later polls don't save at all.
        $this->getJson('/admin/ajax/get-notifications')->assertOk();
        $this->assertInstanceOf(NullSessionHandler::class, session()->driver()->getHandler());
        $this->assertSame($savedAt, session('poll_saved_at'));
    }

    public function test_a_poll_never_saves_while_a_message_is_waiting_for_the_next_page(): void
    {
        $this->actingAsStaff('collector');
        session()->flash('backup_msg', 'Done');

        $this->getJson('/collector/ajax/get-notifications')->assertOk();
        $this->assertInstanceOf(NullSessionHandler::class, session()->driver()->getHandler());
    }

    public function test_admin_cannot_mark_a_collectors_notification(): void
    {
        $this->actingAsStaff('admin');
        $forCollector = $this->notify('collector', 5);

        $this->post('/admin/ajax/mark-notifications-read', ['ids' => (string) $forCollector->id])->assertOk();
        $this->assertSame(0, $forCollector->fresh()->is_read);
    }
}
