<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Notification;
use App\Models\Priority;
use App\Models\Role;
use App\Models\Status;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_master_data_is_seeded(): void
    {
        $this->assertSame(3, Role::count());
        $this->assertSame(4, Priority::count());
        $this->assertSame(5, Status::count());
        $this->assertSame(4, Category::count());
    }

    public function test_each_role_has_a_demo_account_with_known_password(): void
    {
        foreach ([
            'admin@helpdesk.test' => Role::ADMIN,
            'support@helpdesk.test' => Role::IT_SUPPORT,
            'user@helpdesk.test' => Role::USER,
        ] as $email => $role) {
            $user = User::where('email', $email)->firstOrFail();

            $this->assertTrue($user->hasRole($role));
            $this->assertTrue(Hash::check('password', $user->password));
        }
    }

    public function test_demo_tickets_cover_all_statuses_with_valid_codes(): void
    {
        $this->assertGreaterThanOrEqual(20, Ticket::count());
        $this->assertLessThanOrEqual(30, Ticket::count());

        foreach ([Status::OPEN, Status::IN_PROGRESS, Status::PENDING, Status::RESOLVED, Status::CLOSED] as $status) {
            $this->assertTrue(Ticket::withStatus($status)->exists(), "Tidak ada tiket berstatus {$status}");
        }

        Ticket::all()->each(fn (Ticket $t) => $this->assertMatchesRegularExpression('/^TKT-\d{8}-\d{4}$/', $t->ticket_code));
    }

    public function test_seeded_tickets_are_consistent_with_auto_close_rule(): void
    {
        // Tiket Resolved tidak boleh sudah lewat 48 jam (seharusnya sudah Closed oleh scheduler).
        $this->assertSame(0, Ticket::dueForAutoClose()->count());

        // Tiket Closed/Resolved wajib punya resolved_at; tiket aktif tidak.
        Ticket::with('status')->get()->each(function (Ticket $t) {
            $done = in_array($t->status->status, [Status::RESOLVED, Status::CLOSED], true);
            $this->assertSame($done, $t->resolved_at !== null, "resolved_at tidak konsisten pada {$t->ticket_code}");
        });
    }

    public function test_seeded_notifications_include_unread_items(): void
    {
        $this->assertTrue(Notification::unread()->exists());
    }
}
