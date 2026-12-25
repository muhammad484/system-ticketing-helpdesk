<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Notification;
use App\Models\Priority;
use App\Models\Status;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\InteractsWithHelpdesk;
use Tests\TestCase;

class PagesAndNotificationsTest extends TestCase
{
    use InteractsWithHelpdesk, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedMaster();
    }

    // ---- Dashboard ----

    public function test_dashboard_stats_are_scoped_per_role(): void
    {
        $me = $this->employee();
        $other = $this->employee();
        $tech = $this->support();

        $this->makeTicket($me, Status::OPEN);
        $this->makeTicket($me, Status::IN_PROGRESS, assignee: $tech);
        $this->makeTicket($me, Status::RESOLVED, assignee: $tech, attributes: ['resolved_at' => now()]);
        $this->makeTicket($other, Status::OPEN);

        $userStats = $this->actingAs($me)->get('/')->assertOk()->viewData('stats');
        $this->assertSame(['total' => 3, 'needs_attention' => 1, 'in_progress' => 1, 'done' => 1], $userStats);

        $adminStats = $this->actingAs($this->admin())->get('/')->viewData('stats');
        $this->assertSame(4, $adminStats['total']);
        $this->assertSame(2, $adminStats['needs_attention']);
    }

    public function test_dashboard_charts_are_for_staff_only(): void
    {
        $this->makeTicket($this->employee());

        $user = $this->actingAs($this->employee())->get('/')->assertOk();
        $this->assertFalse($user->viewData('showCharts'));
        $this->assertNull($user->viewData('categoryChart'));

        $admin = $this->actingAs($this->admin())->get('/')->assertOk();
        $this->assertTrue($admin->viewData('showCharts'));
        $this->assertSame(1, array_sum($admin->viewData('categoryChart')['data']));
        $this->assertCount(30, $admin->viewData('trendChart')['labels']);
        $this->assertSame(1, array_sum($admin->viewData('trendChart')['data']));
    }

    public function test_dashboard_attention_list_orders_by_priority_and_excludes_finished(): void
    {
        $owner = $this->employee();
        $low = $this->makeTicket($owner, Status::OPEN, Priority::LOW);
        $urgent = $this->makeTicket($owner, Status::OPEN, Priority::URGENT);
        $high = $this->makeTicket($owner, Status::PENDING, Priority::HIGH);
        $this->makeTicket($owner, Status::CLOSED, Priority::URGENT, attributes: ['resolved_at' => now()]);

        $list = $this->actingAs($this->admin())->get('/')->viewData('attentionTickets');

        $this->assertSame([$urgent->id_ticket, $high->id_ticket, $low->id_ticket], $list->pluck('id_ticket')->all());
    }

    // ---- Daftar tiket ----

    public function test_ticket_list_filters_by_status_priority_category_date_and_keyword(): void
    {
        $owner = $this->employee();
        $categoryB = Category::query()->orderByDesc('id_categories')->first();

        $target = $this->makeTicket($owner, Status::IN_PROGRESS, Priority::HIGH, $this->support(), [
            'subject' => 'Wi-Fi ruang rapat putus', 'category_id' => $categoryB->id_categories, 'created_at' => '2026-03-10 09:00:00',
        ]);
        $this->makeTicket($owner, Status::OPEN, Priority::LOW, attributes: ['subject' => 'Mouse rusak', 'created_at' => '2026-01-05 09:00:00']);

        $ids = fn (array $query) => $this->actingAs($this->admin())->get('/tickets?'.http_build_query($query))
            ->assertOk()->viewData('records')->pluck('id_ticket')->all();

        $this->assertSame([$target->id_ticket], $ids(['status' => Status::IN_PROGRESS]));
        $this->assertSame([$target->id_ticket], $ids(['priority_id' => $target->priority_id]));
        $this->assertSame([$target->id_ticket], $ids(['category_id' => $categoryB->id_categories]));
        $this->assertSame([$target->id_ticket], $ids(['start' => '2026-03-01', 'end' => '2026-03-31']));
        $this->assertSame([$target->id_ticket], $ids(['q' => 'rapat']));
        $this->assertSame([$target->id_ticket], $ids(['q' => $target->ticket_code]));
        $this->assertSame([], $ids(['q' => 'tidak-ada']));
    }

    public function test_ticket_list_rejects_invalid_filters(): void
    {
        $this->actingAs($this->admin())->get('/tickets?status=Bogus&end=2026-01-01&start=2026-02-01')
            ->assertSessionHasErrors(['status', 'end']);
    }

    public function test_ticket_list_is_paginated(): void
    {
        $owner = $this->employee();
        for ($i = 0; $i < 20; $i++) {
            $this->makeTicket($owner);
        }

        $records = $this->actingAs($owner)->get('/tickets')->viewData('records');

        $this->assertSame(20, $records->total());
        $this->assertCount(15, $records->items());
    }

    // ---- Detail tiket ----

    public function test_ticket_detail_exposes_abilities_per_role(): void
    {
        $owner = $this->employee();
        $tech = $this->support();
        $ticket = $this->makeTicket($owner, Status::IN_PROGRESS, assignee: $tech);

        $asUser = $this->actingAs($owner)->get("/tickets/{$ticket->ticket_code}")->assertOk();
        $this->assertSame('user', $asUser->viewData('role'));
        $this->assertSame([], $asUser->viewData('nextStatuses'));
        $this->assertFalse($asUser->viewData('can')['updateStatus']);
        $this->assertTrue($asUser->viewData('can')['comment']);

        $asTech = $this->actingAs($tech)->get("/tickets/{$ticket->ticket_code}")->assertOk();
        $this->assertSame([Status::PENDING, Status::RESOLVED], $asTech->viewData('nextStatuses'));

        $asAdmin = $this->actingAs($this->admin())->get("/tickets/{$ticket->ticket_code}")->assertOk();
        $this->assertTrue($asAdmin->viewData('can')['assign']);
        $this->assertCount(1, $asAdmin->viewData('technicians'));
    }

    public function test_create_page_lists_categories_and_priorities(): void
    {
        $response = $this->actingAs($this->employee())->get('/tickets/create')->assertOk();

        $this->assertCount(4, $response->viewData('categories'));
        $this->assertCount(4, $response->viewData('priorities'));
    }

    // ---- Laporan ----

    public function test_report_lists_tickets_resolved_in_period(): void
    {
        $tech = $this->support();
        $owner = $this->employee();

        $inRange = $this->makeTicket($owner, Status::CLOSED, Priority::HIGH, $tech, [
            'created_at' => '2026-03-10 08:00:00', 'resolved_at' => '2026-03-10 10:10:00',
        ]);
        $this->makeTicket($owner, Status::CLOSED, Priority::HIGH, $tech, [
            'created_at' => '2026-01-10 08:00:00', 'resolved_at' => '2026-01-10 10:00:00',
        ]);
        $this->makeTicket($owner, Status::OPEN);

        $rows = $this->actingAs($this->admin())->get('/reports?start=2026-03-01&end=2026-03-31')
            ->assertOk()->viewData('completedTickets');

        $this->assertCount(1, $rows);
        $this->assertSame($inRange->ticket_code, $rows[0]['code']);
        $this->assertSame($tech->name, $rows[0]['technician']);
        $this->assertSame('2j 10m', $rows[0]['duration']);
    }

    public function test_report_pdf_export_returns_a_pdf(): void
    {
        $response = $this->actingAs($this->admin())->get('/reports/export-pdf?start=2026-03-01&end=2026-03-31')->assertOk();

        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));

        $download = $this->actingAs($this->admin())->get('/reports/export-pdf?download=1')->assertOk();
        $this->assertStringContainsString('attachment', $download->headers->get('content-disposition'));
    }

    public function test_report_rejects_end_before_start(): void
    {
        $this->actingAs($this->admin())->get('/reports?start=2026-03-31&end=2026-03-01')->assertSessionHasErrors('end');
    }

    // ---- Notifikasi ----

    public function test_notification_list_and_unread_count_are_scoped_to_the_user(): void
    {
        $me = $this->employee();
        $ticket = $this->makeTicket($me);

        Notification::create(['user_id' => $me->getKey(), 'ticket_id' => $ticket->id_ticket, 'type' => Notification::TYPE_ASSIGNED, 'message' => 'Halo']);
        Notification::create(['user_id' => $this->employee()->getKey(), 'ticket_id' => $ticket->id_ticket, 'type' => Notification::TYPE_ASSIGNED, 'message' => 'Bukan saya']);

        $this->actingAs($me)->getJson('/notifications')
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonCount(1, 'notifications')
            ->assertJsonPath('notifications.0.ticket_code', $ticket->ticket_code);
    }

    public function test_reading_a_notification_marks_it_read_and_opens_the_ticket(): void
    {
        $me = $this->employee();
        $ticket = $this->makeTicket($me);
        $notification = Notification::create(['user_id' => $me->getKey(), 'ticket_id' => $ticket->id_ticket, 'type' => Notification::TYPE_NEW_COMMENT, 'message' => 'Komentar']);

        $this->actingAs($me)->post("/notifications/{$notification->getKey()}/read")
            ->assertRedirect(route('tickets.show', $ticket));

        $this->assertNotNull($notification->refresh()->read_at);
    }

    public function test_user_cannot_read_someone_elses_notification(): void
    {
        $owner = $this->employee();
        $ticket = $this->makeTicket($owner);
        $notification = Notification::create(['user_id' => $owner->getKey(), 'ticket_id' => $ticket->id_ticket, 'type' => Notification::TYPE_ASSIGNED, 'message' => 'x']);

        $this->actingAs($this->employee())->post("/notifications/{$notification->getKey()}/read")->assertForbidden();

        $this->assertNull($notification->refresh()->read_at);
    }

    public function test_mark_all_read_only_affects_the_current_user(): void
    {
        $me = $this->employee();
        $other = $this->employee();
        $ticket = $this->makeTicket($me);

        foreach ([$me, $me, $other] as $user) {
            Notification::create(['user_id' => $user->getKey(), 'ticket_id' => $ticket->id_ticket, 'type' => Notification::TYPE_ASSIGNED, 'message' => 'x']);
        }

        $this->actingAs($me)->postJson('/notifications/mark-all-read')->assertOk()->assertJsonPath('unread_count', 0);

        $this->assertSame(0, $me->notifications()->unread()->count());
        $this->assertSame(1, $other->notifications()->unread()->count());
    }

    // ---- Setting ----

    public function test_user_can_update_profile_but_not_with_a_taken_email(): void
    {
        $me = $this->employee(['email' => 'me@example.test']);
        $this->employee(['email' => 'taken@example.test']);

        $this->actingAs($me)->put('/settings/profile', ['name' => 'Nama Baru', 'email' => 'me@example.test'])->assertSessionHas('success');
        $this->assertSame('Nama Baru', $me->refresh()->name);

        $this->actingAs($me)->put('/settings/profile', ['name' => 'X', 'email' => 'taken@example.test'])->assertSessionHasErrors('email');
    }

    public function test_user_can_change_password_only_with_correct_current_password(): void
    {
        $me = $this->employee(['password' => 'password-lama']);

        $this->actingAs($me)->put('/settings/password', [
            'current_password' => 'salah', 'new_password' => 'password-baru', 'new_password_confirmation' => 'password-baru',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($me)->put('/settings/password', [
            'current_password' => 'password-lama', 'new_password' => 'pendek', 'new_password_confirmation' => 'pendek',
        ])->assertSessionHasErrors('new_password');

        $this->actingAs($me)->put('/settings/password', [
            'current_password' => 'password-lama', 'new_password' => 'password-baru', 'new_password_confirmation' => 'password-baru',
        ])->assertSessionHas('success');

        $this->assertTrue(Hash::check('password-baru', $me->refresh()->password));
    }
}
