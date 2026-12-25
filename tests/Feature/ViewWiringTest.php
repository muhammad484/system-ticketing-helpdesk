<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\Priority;
use App\Models\Status;
use App\Models\TicketComment;
use App\Models\TicketLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithHelpdesk;
use Tests\TestCase;

/** Memastikan view menampilkan data nyata dari controller (bukan data dummy). */
class ViewWiringTest extends TestCase
{
    use InteractsWithHelpdesk, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedMaster();
    }

    public function test_dashboard_shows_real_stats_and_attention_tickets(): void
    {
        $owner = $this->employee();
        $this->makeTicket($owner, Status::OPEN, Priority::URGENT, attributes: ['subject' => 'Server gudang mati total']);
        $this->makeTicket($owner, Status::IN_PROGRESS, assignee: $this->support());

        $admin = $this->actingAs($this->admin())->get('/')->assertOk();

        $admin->assertSee('Server gudang mati total')
            ->assertSee('Distribusi Tiket per Kategori')
            ->assertSee('Tren Laporan Masuk')
            ->assertDontSee('Perbaikan PC Lab 2'); // data dummy lama

        $this->actingAs($owner)->get('/')->assertOk()->assertDontSee('Distribusi Tiket per Kategori');
    }

    public function test_dashboard_empty_state(): void
    {
        $this->actingAs($this->employee())->get('/')->assertOk()->assertSee('Tidak ada tiket yang perlu perhatian');
    }

    public function test_ticket_list_renders_rows_filters_and_status_tabs(): void
    {
        $owner = $this->employee();
        $ticket = $this->makeTicket($owner, Status::PENDING, Priority::HIGH, $this->support(), ['subject' => 'Monitor berkedip']);
        $this->makeTicket($owner, Status::OPEN, attributes: ['subject' => 'Mouse rusak']);

        $this->actingAs($this->admin())->get('/tickets?status=Pending')
            ->assertOk()
            ->assertSee($ticket->ticket_code)
            ->assertSee('Monitor berkedip')
            ->assertDontSee('Mouse rusak')
            ->assertSee(route('tickets.show', $ticket), false);

        $this->actingAs($this->admin())->get('/tickets?q=tidak-ada')->assertOk()->assertSee('Ticket tidak ditemukan');
    }

    public function test_create_form_lists_real_categories_and_priorities(): void
    {
        $this->actingAs($this->employee())->get('/tickets/create')
            ->assertOk()
            ->assertSee('Jaringan &amp; Internet', false)
            ->assertSee('Printer/Scanner')
            ->assertSee('Urgent');
    }

    public function test_ticket_detail_shows_description_comments_logs_and_sla(): void
    {
        $owner = $this->employee(['name' => 'Dewi Pelapor']);
        $tech = $this->support(['name' => 'Budi Teknisi']);
        $ticket = $this->makeTicket($owner, Status::IN_PROGRESS, Priority::HIGH, $tech, ['description' => "Baris satu\nBaris dua"]);

        TicketComment::create(['ticket_id' => $ticket->id_ticket, 'user_id' => $tech->getKey(), 'message' => 'Sedang menuju lokasi']);
        TicketLog::create(['ticket_id' => $ticket->id_ticket, 'user_id' => $tech->getKey(), 'action' => 'Status diubah dari Open menjadi In Progress']);

        $this->actingAs($owner)->get("/tickets/{$ticket->ticket_code}")
            ->assertOk()
            ->assertSee($ticket->ticket_code)
            ->assertSee('Baris satu')
            ->assertSee('Dewi Pelapor')
            ->assertSee('Budi Teknisi')
            ->assertSee('Sedang menuju lokasi')
            ->assertSee('(Teknisi)', false)
            ->assertSee('Diskusi (1)')
            ->assertSee('Status diubah dari Open menjadi In Progress')
            ->assertSee('maks. 8 jam')
            ->assertSee(route('tickets.comments.store', $ticket), false)
            ->assertDontSee(route('tickets.status.update', $ticket), false); // user tidak boleh mengubah status
    }

    public function test_ticket_detail_controls_depend_on_role(): void
    {
        $owner = $this->employee();
        $tech = $this->support();
        $open = $this->makeTicket($owner, Status::OPEN);
        $mine = $this->makeTicket($owner, Status::IN_PROGRESS, assignee: $tech);

        // IT Support: tombol ambil alih untuk tiket Open, form status untuk tiketnya.
        $this->actingAs($tech)->get("/tickets/{$open->ticket_code}")
            ->assertOk()->assertSee('Ambil Alih Tiket')->assertDontSee(route('tickets.assignee.update', $open), false);

        $this->actingAs($tech)->get("/tickets/{$mine->ticket_code}")
            ->assertOk()->assertSee(route('tickets.status.update', $mine), false)->assertDontSee('Ambil Alih Tiket');

        // Admin: form penugasan dengan daftar teknisi.
        $this->actingAs($this->admin())->get("/tickets/{$open->ticket_code}")
            ->assertOk()->assertSee(route('tickets.assignee.update', $open), false)->assertSee($tech->name);
    }

    public function test_status_dropdown_only_offers_valid_transitions(): void
    {
        $tech = $this->support();
        $ticket = $this->makeTicket($this->employee(), Status::IN_PROGRESS, assignee: $tech);

        $html = $this->actingAs($tech)->get("/tickets/{$ticket->ticket_code}")->assertOk()->getContent();

        $this->assertStringContainsString('<option value="Pending">', $html);
        $this->assertStringContainsString('<option value="Resolved">', $html);
        $this->assertStringNotContainsString('<option value="Open">', $html);
        $this->assertStringNotContainsString('<option value="Closed">', $html);
    }

    public function test_closed_ticket_shows_read_only_notice(): void
    {
        $owner = $this->employee();
        $ticket = $this->makeTicket($owner, Status::CLOSED, assignee: $this->support(), attributes: ['resolved_at' => now()->subDays(4)]);

        $this->actingAs($owner)->get("/tickets/{$ticket->ticket_code}")
            ->assertOk()
            ->assertSee('read-only')
            ->assertSee('Diskusi ditutup karena tiket sudah Closed')
            ->assertDontSee(route('tickets.comments.store', $ticket), false);
    }

    public function test_sidebar_bell_shows_unread_count_and_items_for_current_user(): void
    {
        $me = $this->employee();
        $ticket = $this->makeTicket($me);

        Notification::create(['user_id' => $me->getKey(), 'ticket_id' => $ticket->id_ticket, 'type' => Notification::TYPE_NEW_COMMENT, 'message' => 'Komentar baru pada tiket ABC']);
        Notification::create(['user_id' => $this->employee()->getKey(), 'ticket_id' => $ticket->id_ticket, 'type' => Notification::TYPE_ASSIGNED, 'message' => 'Milik orang lain']);

        $this->actingAs($me)->get('/tickets')
            ->assertOk()
            ->assertSee('Komentar baru pada tiket ABC')
            ->assertSee('Belum Dibaca (1)')
            ->assertDontSee('Milik orang lain')
            ->assertSee(route('notifications.mark-all-read'), false);
    }

    public function test_sidebar_hides_admin_menus_for_other_roles(): void
    {
        $this->actingAs($this->employee())->get('/tickets')->assertOk()
            ->assertDontSee(route('reports.index'), false)
            ->assertDontSee(route('master.users.index'), false);

        $this->actingAs($this->admin())->get('/tickets')->assertOk()
            ->assertSee(route('reports.index'), false)
            ->assertSee(route('master.users.index'), false);
    }

    public function test_layout_displays_flash_and_validation_messages(): void
    {
        $user = $this->employee();

        $this->actingAs($user)->withSession(['success' => 'Tiket berhasil dibuat!'])->get('/tickets')->assertSee('Tiket berhasil dibuat!');
        $this->actingAs($user)->withSession(['error' => 'Aksi ditolak'])->get('/tickets')->assertSee('Aksi ditolak');

        $this->actingAs($user)->post('/tickets', [])->assertRedirect();
        $this->actingAs($user)->followingRedirects()->post('/tickets', [])->assertSee('Periksa kembali isian Anda');
    }

    public function test_report_page_shows_completed_tickets_and_summary(): void
    {
        $tech = $this->support(['name' => 'Rina Teknisi']);
        $this->makeTicket($this->employee(), Status::CLOSED, Priority::HIGH, $tech, [
            'subject' => 'Instal ulang laptop', 'created_at' => now()->subHours(5), 'resolved_at' => now()->subHours(3),
        ]);

        $this->actingAs($this->admin())->get('/reports')
            ->assertOk()
            ->assertSee('Instal ulang laptop')
            ->assertSee('Rina Teknisi')
            ->assertSee('2j 0m')
            ->assertDontSee('Perbaikan PC Lab 2');
    }

    public function test_master_pages_show_real_rows_and_lock_core_data(): void
    {
        $admin = $this->admin(['name' => 'Admin Utama']);
        $this->employee(['name' => 'Karyawan Satu', 'email' => 'satu@example.test']);

        $this->actingAs($admin)->get('/master/users')->assertOk()
            ->assertSee('Karyawan Satu')->assertSee('satu@example.test')->assertSee('Keuangan');

        $this->get('/master/roles')->assertOk()->assertSee('Inti sistem')->assertSee('IT Support');
        $this->get('/master/statuses')->assertOk()->assertSee('In Progress')->assertSee('Inti sistem');
        $this->get('/master/departments')->assertOk()->assertSee('Human Resource Development');
        $this->get('/master/categories')->assertOk()->assertSee('Printer/Scanner')
            ->assertSee(route('master.categories.store'), false);
    }

    public function test_settings_page_shows_current_user_profile(): void
    {
        $user = $this->support(['name' => 'Budi Profil', 'email' => 'budi.profil@example.test']);

        $this->actingAs($user)->get('/settings')->assertOk()
            ->assertSee('Budi Profil')->assertSee('budi.profil@example.test')->assertSee('IT Support');
    }

    public function test_login_page_form_posts_email(): void
    {
        $this->get('/login')->assertOk()->assertSee('name="email"', false)->assertDontSee('name="username"', false);
    }
}
