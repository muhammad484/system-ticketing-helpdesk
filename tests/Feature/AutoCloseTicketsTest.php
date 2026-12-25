<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\Status;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithHelpdesk;
use Tests\TestCase;

class AutoCloseTicketsTest extends TestCase
{
    use InteractsWithHelpdesk, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedMaster();
    }

    private function resolvedTicket(int $hoursAgo, $owner = null, $tech = null)
    {
        return $this->makeTicket($owner ?? $this->employee(), Status::RESOLVED, assignee: $tech, attributes: [
            'resolved_at' => now()->subHours($hoursAgo),
        ]);
    }

    public function test_it_closes_tickets_resolved_more_than_48_hours_ago(): void
    {
        $owner = $this->employee();
        $tech = $this->support();
        $ticket = $this->resolvedTicket(49, $owner, $tech);

        $this->artisan('tickets:auto-close')->expectsOutput('1 tiket ditutup otomatis.')->assertSuccessful();

        $this->assertSame(Status::CLOSED, $ticket->refresh()->status->status);
        $this->assertDatabaseHas('ticket_logs', [
            'ticket_id' => $ticket->id_ticket,
            'user_id' => null,
            'action' => 'Ditutup otomatis oleh sistem (melewati batas konfirmasi 48 jam)',
        ]);

        foreach ([$owner, $tech] as $recipient) {
            $this->assertDatabaseHas('notifications', [
                'user_id' => $recipient->getKey(),
                'ticket_id' => $ticket->id_ticket,
                'type' => Notification::TYPE_STATUS_CHANGED,
            ]);
        }
    }

    public function test_boundary_47_hours_stays_resolved_and_49_hours_is_closed(): void
    {
        $recent = $this->resolvedTicket(47);
        $old = $this->resolvedTicket(49);

        $this->artisan('tickets:auto-close')->assertSuccessful();

        $this->assertSame(Status::RESOLVED, $recent->refresh()->status->status);
        $this->assertSame(Status::CLOSED, $old->refresh()->status->status);
    }

    public function test_it_ignores_other_statuses(): void
    {
        $owner = $this->employee();
        $pending = $this->makeTicket($owner, Status::PENDING, attributes: ['resolved_at' => null]);
        $closed = $this->makeTicket($owner, Status::CLOSED, attributes: ['resolved_at' => now()->subDays(10)]);

        $this->artisan('tickets:auto-close')->expectsOutput('0 tiket ditutup otomatis.');

        $this->assertSame(Status::PENDING, $pending->refresh()->status->status);
        $this->assertSame(0, $closed->logs()->count());
    }

    public function test_running_twice_does_not_duplicate_logs(): void
    {
        $ticket = $this->resolvedTicket(60);

        $this->artisan('tickets:auto-close');
        $this->artisan('tickets:auto-close');

        $this->assertSame(1, $ticket->logs()->count());
    }

    public function test_it_is_scheduled_hourly(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($e) => str_contains($e->command, 'tickets:auto-close'));

        $this->assertNotNull($event, 'tickets:auto-close belum dijadwalkan');
        $this->assertSame('0 * * * *', $event->expression);
    }
}
