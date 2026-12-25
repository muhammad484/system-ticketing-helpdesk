<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Notification;
use App\Models\Priority;
use App\Models\Status;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\InteractsWithHelpdesk;
use Tests\TestCase;

class TicketWorkflowTest extends TestCase
{
    use InteractsWithHelpdesk, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedMaster();
        Storage::fake('public');
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Printer tidak bisa mencetak',
            'category_id' => Category::query()->value('id_categories'),
            'priority_id' => Priority::query()->where('priority', Priority::HIGH)->value('id_priority'),
            'description' => 'Printer lantai 2 menampilkan status offline.',
        ], $overrides);
    }

    // ---- Pembuatan tiket ----

    public function test_user_can_create_a_ticket_with_generated_code_and_log(): void
    {
        $user = $this->employee();

        $response = $this->actingAs($user)->post('/tickets', $this->payload());

        $ticket = Ticket::firstOrFail();
        $response->assertRedirect(route('tickets.show', $ticket));

        $this->assertMatchesRegularExpression('/^TKT-'.now()->format('Ymd').'-0001$/', $ticket->ticket_code);
        $this->assertSame('Printer tidak bisa mencetak', $ticket->subject);
        $this->assertSame(Status::OPEN, $ticket->status->status);
        $this->assertSame($user->getKey(), $ticket->user_id);
        $this->assertNull($ticket->assigned_id);
        $this->assertDatabaseHas('ticket_logs', ['ticket_id' => $ticket->id_ticket, 'user_id' => $user->getKey()]);
    }

    public function test_ticket_codes_increment_per_day(): void
    {
        $user = $this->employee();

        $this->actingAs($user)->post('/tickets', $this->payload());
        $this->actingAs($user)->post('/tickets', $this->payload());

        $this->assertEqualsCanonicalizing(
            ['TKT-'.now()->format('Ymd').'-0001', 'TKT-'.now()->format('Ymd').'-0002'],
            Ticket::pluck('ticket_code')->all(),
        );
    }

    public function test_attachment_is_stored_with_random_name(): void
    {
        $file = UploadedFile::fake()->image('bukti-asli.jpg');

        $this->actingAs($this->employee())->post('/tickets', $this->payload(['attachment' => $file]));

        $path = Ticket::firstOrFail()->attachment;

        $this->assertStringStartsWith('tickets/', $path);
        $this->assertStringNotContainsString('bukti-asli', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_ticket_validation_rejects_bad_input(): void
    {
        $user = $this->employee();

        $this->actingAs($user)->post('/tickets', $this->payload(['title' => str_repeat('a', 201)]))->assertSessionHasErrors('title');
        $this->actingAs($user)->post('/tickets', $this->payload(['category_id' => 9999]))->assertSessionHasErrors('category_id');
        $this->actingAs($user)->post('/tickets', $this->payload(['description' => '']))->assertSessionHasErrors('description');
        $this->actingAs($user)->post('/tickets', $this->payload(['attachment' => UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf')]))->assertSessionHasErrors('attachment');
        $this->actingAs($user)->post('/tickets', $this->payload(['attachment' => UploadedFile::fake()->image('besar.png')->size(3000)]))->assertSessionHasErrors('attachment');

        $this->assertSame(0, Ticket::count());
    }

    // ---- Status ----

    public function test_it_support_takes_over_open_ticket_which_starts_progress(): void
    {
        $owner = $this->employee();
        $tech = $this->support();
        $ticket = $this->makeTicket($owner);

        $this->actingAs($tech)->post("/tickets/{$ticket->ticket_code}/take-over")->assertSessionHas('success');

        $ticket->refresh();
        $this->assertSame($tech->getKey(), $ticket->assigned_id);
        $this->assertSame(Status::IN_PROGRESS, $ticket->status->status);
        $this->assertDatabaseHas('ticket_logs', ['ticket_id' => $ticket->id_ticket, 'action' => "Tiket diambil alih oleh {$tech->name}"]);
        $this->assertDatabaseHas('notifications', ['user_id' => $owner->getKey(), 'type' => Notification::TYPE_STATUS_CHANGED]);
    }

    public function test_take_over_is_rejected_when_ticket_already_has_an_assignee(): void
    {
        $ticket = $this->makeTicket($this->employee(), Status::IN_PROGRESS, assignee: $this->support());

        $this->actingAs($this->support())->post("/tickets/{$ticket->ticket_code}/take-over")->assertForbidden();
    }

    public function test_admin_assigns_a_technician_and_open_becomes_in_progress(): void
    {
        $admin = $this->admin();
        $tech = $this->support();
        $ticket = $this->makeTicket($this->employee());

        $this->actingAs($admin)
            ->patch("/tickets/{$ticket->ticket_code}/assignee", ['assigned_id' => $tech->getKey()])
            ->assertSessionHas('success');

        $ticket->refresh();
        $this->assertSame($tech->getKey(), $ticket->assigned_id);
        $this->assertSame(Status::IN_PROGRESS, $ticket->status->status);
        $this->assertDatabaseHas('notifications', ['user_id' => $tech->getKey(), 'type' => Notification::TYPE_ASSIGNED]);
        $this->assertDatabaseHas('ticket_logs', ['ticket_id' => $ticket->id_ticket, 'action' => "Tiket ditugaskan kepada {$tech->name} oleh {$admin->name}"]);
    }

    public function test_only_it_support_accounts_can_be_assigned(): void
    {
        $ticket = $this->makeTicket($this->employee());

        $this->actingAs($this->admin())
            ->patch("/tickets/{$ticket->ticket_code}/assignee", ['assigned_id' => $this->employee()->getKey()])
            ->assertSessionHasErrors('assigned_id');

        $this->assertNull($ticket->refresh()->assigned_id);
    }

    public function test_assignee_can_walk_the_lifecycle_and_resolved_at_is_managed(): void
    {
        $owner = $this->employee();
        $tech = $this->support();
        $ticket = $this->makeTicket($owner, Status::IN_PROGRESS, assignee: $tech);
        $url = "/tickets/{$ticket->ticket_code}/status";

        $this->actingAs($tech)->patch($url, ['status' => Status::PENDING])->assertSessionHas('success');
        $this->assertNull($ticket->refresh()->resolved_at);

        $this->actingAs($tech)->patch($url, ['status' => Status::RESOLVED]);
        $this->assertNotNull($ticket->refresh()->resolved_at);

        // Resolved -> Pending (PRD): resolved_at dikosongkan lagi.
        $this->actingAs($tech)->patch($url, ['status' => Status::PENDING]);
        $this->assertNull($ticket->refresh()->resolved_at);

        $this->actingAs($tech)->patch($url, ['status' => Status::IN_PROGRESS]);
        $this->actingAs($tech)->patch($url, ['status' => Status::RESOLVED]);
        $this->actingAs($tech)->patch($url, ['status' => Status::CLOSED]);

        $ticket->refresh();
        $this->assertSame(Status::CLOSED, $ticket->status->status);
        $this->assertNotNull($ticket->resolved_at);
        $this->assertGreaterThanOrEqual(6, $ticket->logs()->where('action', 'like', 'Status diubah%')->count());
        $this->assertTrue(Notification::where('user_id', $owner->getKey())->where('type', Notification::TYPE_STATUS_CHANGED)->exists());
    }

    public function test_invalid_transitions_are_rejected(): void
    {
        $tech = $this->support();
        $ticket = $this->makeTicket($this->employee(), Status::IN_PROGRESS, assignee: $tech);

        // In Progress tidak boleh langsung ke Closed atau kembali ke Open.
        foreach ([Status::CLOSED, Status::OPEN, Status::IN_PROGRESS] as $target) {
            $this->actingAs($tech)
                ->patch("/tickets/{$ticket->ticket_code}/status", ['status' => $target])
                ->assertSessionHasErrors('status');
        }

        $this->assertSame(Status::IN_PROGRESS, $ticket->refresh()->status->status);
    }

    public function test_admin_cannot_start_an_unassigned_ticket_without_assigning(): void
    {
        $ticket = $this->makeTicket($this->employee());

        $this->actingAs($this->admin())
            ->patch("/tickets/{$ticket->ticket_code}/status", ['status' => Status::IN_PROGRESS])
            ->assertSessionHasErrors('status');
    }

    public function test_it_support_changing_open_ticket_status_takes_it_over(): void
    {
        $tech = $this->support();
        $ticket = $this->makeTicket($this->employee());

        $this->actingAs($tech)->patch("/tickets/{$ticket->ticket_code}/status", ['status' => Status::IN_PROGRESS]);

        $this->assertSame($tech->getKey(), $ticket->refresh()->assigned_id);
    }

    public function test_closed_ticket_is_read_only(): void
    {
        $owner = $this->employee();
        $tech = $this->support();
        $ticket = $this->makeTicket($owner, Status::CLOSED, assignee: $tech, attributes: ['resolved_at' => now()->subDays(3)]);
        $code = $ticket->ticket_code;

        $this->actingAs($tech)->patch("/tickets/{$code}/status", ['status' => Status::IN_PROGRESS])->assertForbidden();
        $this->actingAs($owner)->post("/tickets/{$code}/comments", ['comment' => 'Halo'])->assertForbidden();
        $this->actingAs($this->admin())->patch("/tickets/{$code}/assignee", ['assigned_id' => $tech->getKey()])->assertForbidden();

        $this->assertSame(0, $ticket->comments()->count());
        $this->actingAs($owner)->get("/tickets/{$code}")->assertOk();
    }

    // ---- Komentar ----

    public function test_comment_notifies_the_other_party_with_attachment(): void
    {
        $owner = $this->employee();
        $tech = $this->support();
        $ticket = $this->makeTicket($owner, Status::IN_PROGRESS, assignee: $tech);

        $this->actingAs($owner)->post("/tickets/{$ticket->ticket_code}/comments", [
            'comment' => 'Masih belum bisa, ini foto layarnya.',
            'attachment' => UploadedFile::fake()->image('layar.png'),
        ])->assertSessionHas('success');

        $comment = $ticket->comments()->firstOrFail();
        $this->assertSame($owner->getKey(), $comment->user_id);
        Storage::disk('public')->assertExists($comment->attachment);

        $this->assertDatabaseHas('notifications', ['user_id' => $tech->getKey(), 'type' => Notification::TYPE_NEW_COMMENT]);
        $this->assertDatabaseMissing('notifications', ['user_id' => $owner->getKey()]);

        // Balasan teknisi memberi notifikasi ke pelapor.
        $this->actingAs($tech)->post("/tickets/{$ticket->ticket_code}/comments", ['comment' => 'Kami cek ya.']);
        $this->assertDatabaseHas('notifications', ['user_id' => $owner->getKey(), 'type' => Notification::TYPE_NEW_COMMENT]);
    }

    public function test_comment_validation(): void
    {
        $owner = $this->employee();
        $ticket = $this->makeTicket($owner);

        $this->actingAs($owner)->post("/tickets/{$ticket->ticket_code}/comments", ['comment' => ''])->assertSessionHasErrors('comment');
        $this->actingAs($owner)->post("/tickets/{$ticket->ticket_code}/comments", [
            'comment' => 'x',
            'attachment' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('attachment');
    }

    public function test_other_user_cannot_comment_on_foreign_ticket(): void
    {
        $ticket = $this->makeTicket($this->employee());

        $this->actingAs($this->employee())->post("/tickets/{$ticket->ticket_code}/comments", ['comment' => 'Hai'])->assertForbidden();
    }
}
