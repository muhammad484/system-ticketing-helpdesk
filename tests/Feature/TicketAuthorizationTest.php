<?php

namespace Tests\Feature;

use App\Models\Status;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithHelpdesk;
use Tests\TestCase;

class TicketAuthorizationTest extends TestCase
{
    use InteractsWithHelpdesk, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedMaster();
    }

    public function test_user_only_sees_own_tickets_in_the_list(): void
    {
        $me = $this->employee();
        $other = $this->employee();
        $mine = $this->makeTicket($me);
        $theirs = $this->makeTicket($other);

        $records = $this->actingAs($me)->get('/tickets')->assertOk()->viewData('records');

        $this->assertTrue($records->contains('id_ticket', $mine->id_ticket));
        $this->assertFalse($records->contains('id_ticket', $theirs->id_ticket));
    }

    public function test_user_cannot_open_another_users_ticket_by_code(): void
    {
        $ticket = $this->makeTicket($this->employee());

        $this->actingAs($this->employee())->get("/tickets/{$ticket->ticket_code}")->assertForbidden();
    }

    public function test_it_support_sees_open_and_assigned_tickets_only(): void
    {
        $tech = $this->support();
        $otherTech = $this->support();
        $owner = $this->employee();

        $open = $this->makeTicket($owner, Status::OPEN);
        $assigned = $this->makeTicket($owner, Status::IN_PROGRESS, assignee: $tech);
        $foreign = $this->makeTicket($owner, Status::IN_PROGRESS, assignee: $otherTech);

        $records = $this->actingAs($tech)->get('/tickets')->viewData('records');

        $this->assertTrue($records->contains('id_ticket', $open->id_ticket));
        $this->assertTrue($records->contains('id_ticket', $assigned->id_ticket));
        $this->assertFalse($records->contains('id_ticket', $foreign->id_ticket));

        $this->actingAs($tech)->get("/tickets/{$foreign->ticket_code}")->assertForbidden();
    }

    public function test_admin_sees_every_ticket(): void
    {
        $ticket = $this->makeTicket($this->employee(), Status::IN_PROGRESS, assignee: $this->support());

        $this->actingAs($this->admin())->get("/tickets/{$ticket->ticket_code}")->assertOk();
    }

    public function test_user_cannot_change_status_assign_or_take_over(): void
    {
        $owner = $this->employee();
        $ticket = $this->makeTicket($owner);
        $tech = $this->support();

        $this->actingAs($owner)->patch("/tickets/{$ticket->ticket_code}/status", ['status' => Status::IN_PROGRESS])->assertForbidden();
        $this->actingAs($owner)->patch("/tickets/{$ticket->ticket_code}/assignee", ['assigned_id' => $tech->getKey()])->assertForbidden();
        $this->actingAs($owner)->post("/tickets/{$ticket->ticket_code}/take-over")->assertForbidden();

        $this->assertSame(Status::OPEN, $ticket->refresh()->status->status);
    }

    public function test_it_support_cannot_assign_tickets(): void
    {
        $ticket = $this->makeTicket($this->employee());
        $tech = $this->support();

        $this->actingAs($tech)->patch("/tickets/{$ticket->ticket_code}/assignee", ['assigned_id' => $tech->getKey()])->assertForbidden();
    }

    public function test_reports_and_master_data_are_admin_only(): void
    {
        $uris = ['/reports', '/reports/export-pdf', '/master/users', '/master/roles', '/master/departments', '/master/categories', '/master/statuses'];

        foreach ([$this->support(), $this->employee()] as $user) {
            foreach ($uris as $uri) {
                $this->actingAs($user)->get($uri)->assertForbidden();
            }
        }

        foreach ($uris as $uri) {
            $this->actingAs($this->admin())->get($uri)->assertOk();
        }
    }

    public function test_master_write_actions_are_admin_only(): void
    {
        $this->actingAs($this->employee())
            ->post('/master/categories', ['name' => 'Baru'])
            ->assertForbidden();

        $this->assertDatabaseMissing('categories', ['categories' => 'Baru']);
    }
}
