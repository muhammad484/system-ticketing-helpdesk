<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tickets:auto-close')]
#[Description('Tutup otomatis tiket Resolved yang melewati batas konfirmasi 48 jam (FR-11)')]
class AutoCloseResolvedTickets extends Command
{
    public function handle(TicketService $service): int
    {
        $closed = 0;

        // chunkById agar aman saat baris berubah status selama iterasi.
        Ticket::query()->dueForAutoClose()->chunkById(100, function ($tickets) use ($service, &$closed) {
            foreach ($tickets as $ticket) {
                if ($service->closeAutomatically($ticket)) {
                    $closed++;
                }
            }
        }, 'id_ticket');

        $this->info("{$closed} tiket ditutup otomatis.");

        return self::SUCCESS;
    }
}
