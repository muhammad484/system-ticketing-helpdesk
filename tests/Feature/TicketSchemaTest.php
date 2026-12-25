<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Notification;
use App\Models\Priority;
use App\Models\Role;
use App\Models\Status;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\TicketLog;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_memiliki_role_dan_departemen(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->isStaff());
        $this->assertFalse($admin->isItSupport());
        $this->assertNotNull($admin->department);
        $this->assertSame(Role::ADMIN, $admin->role->role);
        $this->assertNotNull($admin->created_at);
    }

    public function test_tiket_memiliki_relasi_lengkap(): void
    {
        $pelapor = User::factory()->user()->create();
        $teknisi = User::factory()->itSupport()->create();

        $ticket = Ticket::factory()
            ->status(Status::IN_PROGRESS)
            ->priority(Priority::URGENT)
            ->create(['user_id' => $pelapor->id_user, 'assigned_id' => $teknisi->id_user]);

        $ticket->refresh();

        $this->assertTrue($ticket->user->is($pelapor));
        $this->assertTrue($ticket->assignee->is($teknisi));
        $this->assertInstanceOf(Category::class, $ticket->category);
        $this->assertSame(Status::IN_PROGRESS, $ticket->status->status);
        $this->assertSame(Priority::URGENT, $ticket->priority->priority);
        $this->assertCount(1, $pelapor->tickets);
        $this->assertCount(1, $teknisi->assignedTickets);
    }

    public function test_route_key_memakai_ticket_code(): void
    {
        $ticket = Ticket::factory()->create();

        $this->assertSame('ticket_code', $ticket->getRouteKeyName());
        $this->assertSame($ticket->getKey(), Ticket::where('ticket_code', $ticket->ticket_code)->value('id_ticket'));
    }

    public function test_ticket_code_harus_unik(): void
    {
        Ticket::factory()->create(['ticket_code' => 'TKT-20251117-0001']);

        $this->expectException(QueryException::class);
        Ticket::factory()->create(['ticket_code' => 'TKT-20251117-0001']);
    }

    public function test_komentar_log_dan_notifikasi_terhubung_ke_tiket(): void
    {
        $ticket = Ticket::factory()->create();
        $user = User::factory()->create();

        TicketComment::factory()->create(['ticket_id' => $ticket->id_ticket, 'user_id' => $user->id_user]);
        TicketLog::factory()->create(['ticket_id' => $ticket->id_ticket, 'user_id' => $user->id_user]);
        Notification::factory()->create(['ticket_id' => $ticket->id_ticket, 'user_id' => $user->id_user]);

        $this->assertCount(1, $ticket->comments);
        $this->assertCount(1, $ticket->logs);
        $this->assertCount(1, $ticket->notifications);
        $this->assertCount(1, $user->notifications);
    }

    public function test_log_aksi_sistem_boleh_tanpa_user(): void
    {
        $ticket = Ticket::factory()->create();

        $log = TicketLog::create([
            'ticket_id' => $ticket->id_ticket,
            'user_id' => null,
            'action' => 'Ditutup otomatis oleh sistem (melewati batas konfirmasi 48 jam)',
        ]);

        $this->assertNull($log->user);
        $this->assertNotNull($log->created_at);
    }

    public function test_menghapus_tiket_menghapus_komentar_log_dan_notifikasi(): void
    {
        $ticket = Ticket::factory()->create();
        TicketComment::factory()->create(['ticket_id' => $ticket->id_ticket]);
        TicketLog::factory()->create(['ticket_id' => $ticket->id_ticket]);
        Notification::factory()->create(['ticket_id' => $ticket->id_ticket]);

        $ticket->delete();

        $this->assertSame(0, TicketComment::count());
        $this->assertSame(0, TicketLog::count());
        $this->assertSame(0, Notification::count());
    }

    public function test_notifikasi_unread_scope(): void
    {
        $user = User::factory()->create();
        Notification::factory()->count(2)->create(['user_id' => $user->id_user]);
        Notification::factory()->create(['user_id' => $user->id_user, 'read_at' => now()]);

        $this->assertSame(2, $user->notifications()->unread()->count());
    }

    public function test_scope_visible_to_membatasi_tiket_per_role(): void
    {
        $user = User::factory()->user()->create();
        $lain = User::factory()->user()->create();
        $teknisi = User::factory()->itSupport()->create();
        $admin = User::factory()->admin()->create();

        $milikUser = Ticket::factory()->status(Status::IN_PROGRESS)->create(['user_id' => $user->id_user]);
        $milikLain = Ticket::factory()->status(Status::IN_PROGRESS)->create(['user_id' => $lain->id_user]);
        $openLain = Ticket::factory()->status(Status::OPEN)->create(['user_id' => $lain->id_user]);
        $ditugaskan = Ticket::factory()->status(Status::IN_PROGRESS)
            ->create(['user_id' => $lain->id_user, 'assigned_id' => $teknisi->id_user]);

        $this->assertEquals([$milikUser->id_ticket], Ticket::visibleTo($user)->pluck('id_ticket')->all());
        $this->assertEqualsCanonicalizing(
            [$openLain->id_ticket, $ditugaskan->id_ticket],
            Ticket::visibleTo($teknisi)->pluck('id_ticket')->all()
        );
        $this->assertSame(4, Ticket::visibleTo($admin)->count());
        $this->assertNotContains($milikLain->id_ticket, Ticket::visibleTo($user)->pluck('id_ticket')->all());
    }

    public function test_scope_due_for_auto_close_batas_48_jam(): void
    {
        $lewat = Ticket::factory()->resolvedAt(now()->subHours(49))->create();
        Ticket::factory()->resolvedAt(now()->subHours(47))->create();
        Ticket::factory()->status(Status::IN_PROGRESS)->create(['resolved_at' => now()->subHours(100)]);

        $this->assertEquals([$lewat->id_ticket], Ticket::dueForAutoClose()->pluck('id_ticket')->all());
    }

    public function test_created_between_dan_with_status(): void
    {
        Ticket::factory()->status(Status::OPEN)->create(['created_at' => '2025-02-10 08:00:00']);
        $dalam = Ticket::factory()->status(Status::OPEN)->create(['created_at' => '2025-02-18 08:00:00']);
        Ticket::factory()->status(Status::CLOSED)->create(['created_at' => '2025-02-18 09:00:00']);

        $hasil = Ticket::withStatus(Status::OPEN)->createdBetween('2025-02-15', '2025-02-20')->get();

        $this->assertEquals([$dalam->id_ticket], $hasil->pluck('id_ticket')->all());
    }

    public function test_sla_deadline_dan_pelanggaran(): void
    {
        $urgent = Ticket::factory()->priority(Priority::URGENT)->create(['created_at' => now()->subHours(5)]);
        $low = Ticket::factory()->priority(Priority::LOW)->create(['created_at' => now()->subHours(5)]);

        $this->assertSame(4, $urgent->priority->slaHours());
        $this->assertSame(48, $low->priority->slaHours());
        $this->assertTrue($urgent->fresh()->isSlaBreached());
        $this->assertFalse($low->fresh()->isSlaBreached());
        $this->assertEqualsWithDelta(5 * 3600, $low->fresh()->durationInSeconds(), 5);
    }
}
