<?php

namespace App\Services;

use App\Models\Ticket;
use Carbon\CarbonInterface;
use RuntimeException;

/**
 * Membuat kode tiket TKT-YYYYMMDD-XXXX (FR-04): urutan 4 digit di-reset tiap hari.
 * Keunikan dijamin unique index di database; TicketService mengulang jika terjadi bentrok.
 */
class TicketCodeGenerator
{
    public function next(?CarbonInterface $date = null): string
    {
        $prefix = 'TKT-'.($date ?? now())->format('Ymd').'-';

        // Panjang kode tetap, sehingga urutan string sama dengan urutan angka.
        $last = Ticket::query()->where('ticket_code', 'like', $prefix.'%')->max('ticket_code');
        $sequence = $last ? ((int) substr($last, -4)) + 1 : 1;

        if ($sequence > 9999) {
            throw new RuntimeException('Batas 9999 tiket per hari tercapai.');
        }

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
