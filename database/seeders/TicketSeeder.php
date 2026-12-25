<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Notification;
use App\Models\Priority;
use App\Models\Status;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\TicketLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * 26 tiket demo dengan variasi status, prioritas, kategori, komentar, log, dan notifikasi.
 * Waktu dihitung relatif terhadap "sekarang" agar timer SLA dan auto-close tampak realistis.
 */
class TicketSeeder extends Seeder
{
    /** @var array<string, int> urutan tiket per tanggal untuk kode TKT-YYYYMMDD-XXXX */
    private array $sequence = [];

    public function run(): void
    {
        if (Ticket::query()->exists()) {
            return;
        }

        $now = Carbon::now();
        $admin = User::query()->where('email', 'admin@helpdesk.test')->firstOrFail();

        // Urutkan dari yang terlama supaya nomor urut kode tiket mengikuti kronologi.
        $rows = collect($this->tickets())->sortByDesc('ago')->values();

        foreach ($rows as $row) {
            $this->createTicket($row, $admin, $now);
        }
    }

    private function createTicket(array $row, User $admin, Carbon $now): void
    {
        $requester = $this->user($row['by']);
        $tech = isset($row['to']) ? $this->user($row['to']) : null;

        $createdAt = $now->copy()->subHours($row['ago']);
        $status = $row['status'];
        $hasResolved = in_array($status, [Status::RESOLVED, Status::CLOSED], true);
        $resolvedAt = $hasResolved ? $createdAt->copy()->addHours($row['res']) : null;

        $date = $createdAt->format('Ymd');
        $this->sequence[$date] = ($this->sequence[$date] ?? 0) + 1;

        $ticket = new Ticket;
        $ticket->forceFill([
            'ticket_code' => sprintf('TKT-%s-%04d', $date, $this->sequence[$date]),
            'user_id' => $requester->getKey(),
            'assigned_id' => $tech?->getKey(),
            'category_id' => Category::query()->where('categories', $row['cat'])->value('id_categories'),
            'subject' => $row['subject'],
            'description' => $row['desc'],
            'priority_id' => Priority::query()->where('priority', $row['prio'])->value('id_priority'),
            'status_id' => Status::query()->where('status', $status)->value('id_status'),
            'attachment' => null,
            'resolved_at' => $resolvedAt,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ])->save();

        $last = $createdAt->copy();

        $this->log($ticket, $requester, "Tiket dibuat oleh {$requester->name}", $createdAt);

        // Penugasan.
        $assignedAt = $createdAt->copy()->addMinutes(30);
        if ($tech) {
            $this->log($ticket, $admin, "Tiket ditugaskan kepada {$tech->name} oleh {$admin->name}", $assignedAt);
            $this->notify($tech, $ticket, Notification::TYPE_ASSIGNED, "Tiket {$ticket->ticket_code} ditugaskan kepada Anda", $assignedAt, $now);
            $last = $assignedAt->copy();
        }

        // Rantai perubahan status.
        $chain = match ($status) {
            Status::IN_PROGRESS => [[Status::OPEN, Status::IN_PROGRESS]],
            Status::PENDING => [[Status::OPEN, Status::IN_PROGRESS], [Status::IN_PROGRESS, Status::PENDING]],
            Status::RESOLVED => [[Status::OPEN, Status::IN_PROGRESS], [Status::IN_PROGRESS, Status::RESOLVED]],
            Status::CLOSED => [[Status::OPEN, Status::IN_PROGRESS], [Status::IN_PROGRESS, Status::RESOLVED], [Status::RESOLVED, Status::CLOSED]],
            default => [],
        };

        foreach ($chain as $i => [$from, $to]) {
            if ($to === Status::RESOLVED) {
                $at = $resolvedAt->copy();
            } elseif ($to === Status::CLOSED) {
                $at = $resolvedAt->copy()->addHours(Ticket::AUTO_CLOSE_HOURS);
            } elseif ($to === Status::PENDING) {
                $at = $createdAt->copy()->addHours(max(2, (int) ($row['ago'] / 4)));
            } else {
                $at = $assignedAt->copy()->addMinutes(20);
            }

            if ($to === Status::CLOSED) {
                $this->log($ticket, null, 'Ditutup otomatis oleh sistem (melewati batas konfirmasi 48 jam)', $at);
            } else {
                $this->log($ticket, $tech ?? $admin, "Status diubah dari {$from} menjadi {$to} oleh teknisi ({$tech?->name})", $at);
            }

            $this->notify($requester, $ticket, Notification::TYPE_STATUS_CHANGED, "Status tiket {$ticket->ticket_code} diubah menjadi {$to}", $at, $now);
            $last = $at->copy();
        }

        // Komentar diskusi.
        if ($tech && $status !== Status::OPEN) {
            $span = max(1, $last->diffInMinutes($assignedAt));
            foreach ($this->comments($status) as $n => [$who, $text]) {
                $author = $who === 'tech' ? $tech : $requester;
                $at = $assignedAt->copy()->addMinutes((int) (($n + 1) * $span / 5));

                $comment = new TicketComment;
                $comment->forceFill([
                    'ticket_id' => $ticket->getKey(),
                    'user_id' => $author->getKey(),
                    'message' => $text,
                    'attachment' => null,
                    'created_at' => $at,
                ])->save();

                $target = $who === 'tech' ? $requester : $tech;
                $this->notify($target, $ticket, Notification::TYPE_NEW_COMMENT, "Komentar baru pada tiket {$ticket->ticket_code}", $at, $now);
            }
        }

        $ticket->forceFill(['updated_at' => $last])->save();
    }

    private function log(Ticket $ticket, ?User $user, string $action, Carbon $at): void
    {
        $log = new TicketLog;
        $log->forceFill([
            'ticket_id' => $ticket->getKey(),
            'user_id' => $user?->getKey(),
            'action' => $action,
            'created_at' => $at,
        ])->save();
    }

    /** Notifikasi lebih tua dari 24 jam dianggap sudah dibaca; yang baru dibiarkan belum dibaca. */
    private function notify(User $to, Ticket $ticket, string $type, string $message, Carbon $at, Carbon $now): void
    {
        $notification = new Notification;
        $notification->forceFill([
            'user_id' => $to->getKey(),
            'ticket_id' => $ticket->getKey(),
            'type' => $type,
            'message' => $message,
            'read_at' => $at->diffInHours($now) > 24 ? $at->copy()->addMinutes(30) : null,
            'created_at' => $at,
        ])->save();
    }

    private function user(string $email): User
    {
        return User::query()->where('email', $email.'@helpdesk.test')->firstOrFail();
    }

    /** @return array<int, array{0: string, 1: string}> */
    private function comments(string $status): array
    {
        return match ($status) {
            Status::IN_PROGRESS => [
                ['tech', 'Halo, laporan sudah kami terima dan sedang dicek. Mohon tetap siaga jika perlu diminta informasi tambahan.'],
                ['user', 'Baik, terima kasih. Kendalanya masih terjadi sampai sekarang.'],
            ],
            Status::PENDING => [
                ['tech', 'Hasil pengecekan awal menunjukkan perlu penggantian komponen/lisensi. Tiket kami tahan sementara menunggu pengadaan.'],
                ['user', 'Baik, kabari saya jika sudah tersedia ya.'],
            ],
            Status::RESOLVED => [
                ['tech', 'Kendala sudah kami tangani. Silakan dicoba kembali dan konfirmasi jika sudah normal.'],
                ['user', 'Sudah bisa dipakai lagi, terima kasih!'],
            ],
            Status::CLOSED => [
                ['tech', 'Perbaikan selesai dan sudah diuji. Tiket kami tandai selesai.'],
                ['user', 'Terima kasih atas bantuannya, sudah normal.'],
            ],
            default => [],
        };
    }

    /**
     * ago = berapa jam yang lalu tiket dibuat, res = berapa jam sejak dibuat sampai Resolved.
     * Resolved: (ago - res) < 48 jam. Closed: (ago - res) > 48 jam agar konsisten dengan auto-close.
     *
     * @return array<int, array<string, mixed>>
     */
    private function tickets(): array
    {
        $N = Status::OPEN;
        $P = Status::IN_PROGRESS;
        $W = Status::PENDING;
        $R = Status::RESOLVED;
        $C = Status::CLOSED;

        $net = 'Jaringan & Internet';
        $hw = 'Hardware/PC/Laptop';
        $sw = 'Software/Aplikasi';
        $pr = 'Printer/Scanner';

        return [
            // Open
            ['subject' => 'Internet seluruh lantai 2 mati', 'desc' => 'Sejak pagi semua PC di lantai 2 tidak bisa mengakses internet maupun aplikasi internal. Lampu indikator switch tampak normal.', 'cat' => $net, 'prio' => Priority::URGENT, 'status' => $N, 'by' => 'user', 'ago' => 3],
            ['subject' => 'Tidak bisa login ke sistem ERP', 'desc' => 'Muncul pesan "kredensial tidak valid" padahal password belum pernah diganti. Dibutuhkan untuk closing laporan hari ini.', 'cat' => $sw, 'prio' => Priority::HIGH, 'status' => $N, 'by' => 'andi', 'ago' => 6],
            ['subject' => 'Printer lantai 1 sering paper jam', 'desc' => 'Kertas sering macet saat mencetak lebih dari 5 lembar sekaligus. Sudah dicoba ganti kertas tetapi masih terjadi.', 'cat' => $pr, 'prio' => Priority::MEDIUM, 'status' => $N, 'by' => 'siti', 'ago' => 20],
            ['subject' => 'Permintaan instalasi Adobe Reader', 'desc' => 'Mohon dipasangkan Adobe Reader di PC baru divisi pemasaran untuk membuka dokumen kontrak.', 'cat' => $sw, 'prio' => Priority::LOW, 'status' => $N, 'by' => 'rizky', 'ago' => 30],
            ['subject' => 'Mouse tidak berfungsi', 'desc' => 'Kursor tidak bergerak sama sekali. Sudah dicoba pindah port USB dan restart.', 'cat' => $hw, 'prio' => Priority::MEDIUM, 'status' => $N, 'by' => 'maya', 'ago' => 50],

            // In Progress
            ['subject' => 'Laptop tidak bisa menyala setelah update', 'desc' => 'Setelah update Windows semalam laptop hanya menampilkan logo lalu mati sendiri. Data penting belum di-backup.', 'cat' => $hw, 'prio' => Priority::URGENT, 'status' => $P, 'by' => 'user', 'to' => 'support', 'ago' => 5],
            ['subject' => 'Koneksi ke kantor cabang putus', 'desc' => 'Aplikasi yang terhubung ke server cabang timeout sejak dini hari. Transaksi cabang tertahan.', 'cat' => $net, 'prio' => Priority::URGENT, 'status' => $P, 'by' => 'user', 'to' => 'rina.support', 'ago' => 9],
            ['subject' => 'VPN sering terputus saat WFH', 'desc' => 'Koneksi VPN terputus setiap 10-15 menit sehingga sesi remote desktop ikut terputus.', 'cat' => $net, 'prio' => Priority::HIGH, 'status' => $P, 'by' => 'andi', 'to' => 'rina.support', 'ago' => 26],
            ['subject' => 'Outlook tidak bisa sinkron email', 'desc' => 'Email baru tidak masuk ke Outlook desktop, sementara di webmail normal.', 'cat' => $sw, 'prio' => Priority::MEDIUM, 'status' => $P, 'by' => 'siti', 'to' => 'support', 'ago' => 30],
            ['subject' => 'Scanner tidak terdeteksi di PC', 'desc' => 'Scanner di meja resepsionis tidak muncul di daftar perangkat setelah PC diganti.', 'cat' => $pr, 'prio' => Priority::LOW, 'status' => $P, 'by' => 'rizky', 'to' => 'rina.support', 'ago' => 70],

            // Pending
            ['subject' => 'Monitor berkedip, menunggu penggantian unit', 'desc' => 'Layar monitor berkedip dan muncul garis vertikal. Kabel sudah diganti tetapi masalah tetap ada.', 'cat' => $hw, 'prio' => Priority::HIGH, 'status' => $W, 'by' => 'maya', 'to' => 'support', 'ago' => 100],
            ['subject' => 'Lisensi Microsoft Office habis', 'desc' => 'Muncul peringatan produk tidak berlisensi dan fitur editing dibatasi.', 'cat' => $sw, 'prio' => Priority::MEDIUM, 'status' => $W, 'by' => 'user', 'to' => 'rina.support', 'ago' => 120],
            ['subject' => 'Penambahan access point ruang rapat', 'desc' => 'Sinyal Wi-Fi di ruang rapat lantai 3 lemah, sering putus saat video conference.', 'cat' => $net, 'prio' => Priority::LOW, 'status' => $W, 'by' => 'andi', 'to' => 'support', 'ago' => 150],

            // Resolved (belum lewat 48 jam)
            ['subject' => 'Server file tidak bisa diakses', 'desc' => 'Folder bersama divisi tidak bisa dibuka, muncul error "network path not found".', 'cat' => $net, 'prio' => Priority::URGENT, 'status' => $R, 'by' => 'siti', 'to' => 'rina.support', 'ago' => 30, 'res' => 3],
            ['subject' => 'Aplikasi absensi error 500', 'desc' => 'Halaman absensi menampilkan Internal Server Error saat karyawan melakukan check-in.', 'cat' => $sw, 'prio' => Priority::HIGH, 'status' => $R, 'by' => 'rizky', 'to' => 'support', 'ago' => 40, 'res' => 6],
            ['subject' => 'Printer tidak mau mencetak dari laptop', 'desc' => 'Antrean cetak menumpuk dan status printer "offline" padahal menyala.', 'cat' => $pr, 'prio' => Priority::MEDIUM, 'status' => $R, 'by' => 'maya', 'to' => 'rina.support', 'ago' => 30, 'res' => 10],
            ['subject' => 'Keyboard beberapa tombol tidak berfungsi', 'desc' => 'Tombol huruf A, S, dan D tidak merespons.', 'cat' => $hw, 'prio' => Priority::LOW, 'status' => $R, 'by' => 'user', 'to' => 'support', 'ago' => 24, 'res' => 20],
            ['subject' => 'Excel sering not responding', 'desc' => 'Excel membeku saat membuka file rekap bulanan berukuran besar.', 'cat' => $sw, 'prio' => Priority::MEDIUM, 'status' => $R, 'by' => 'user', 'to' => 'support', 'ago' => 28, 'res' => 8],

            // Closed
            ['subject' => 'Wi-Fi ruang meeting lambat', 'desc' => 'Kecepatan Wi-Fi di ruang meeting sangat lambat saat jam sibuk.', 'cat' => $net, 'prio' => Priority::HIGH, 'status' => $C, 'by' => 'andi', 'to' => 'rina.support', 'ago' => 240, 'res' => 7],
            ['subject' => 'Reset password email kantor', 'desc' => 'Lupa password email kantor dan akun terkunci setelah beberapa kali salah memasukkan password.', 'cat' => $sw, 'prio' => Priority::MEDIUM, 'status' => $C, 'by' => 'siti', 'to' => 'support', 'ago' => 300, 'res' => 2],
            ['subject' => 'PC kasir mati total', 'desc' => 'PC di meja kasir tidak menyala sama sekali, lampu power tidak hidup.', 'cat' => $hw, 'prio' => Priority::URGENT, 'status' => $C, 'by' => 'rizky', 'to' => 'rina.support', 'ago' => 360, 'res' => 3],
            ['subject' => 'Ganti toner printer', 'desc' => 'Hasil cetak pucat dan bergaris. Mohon penggantian toner.', 'cat' => $pr, 'prio' => Priority::LOW, 'status' => $C, 'by' => 'maya', 'to' => 'support', 'ago' => 420, 'res' => 30],
            ['subject' => 'Port LAN meja tidak aktif', 'desc' => 'Kabel LAN di meja baru tidak mendapat koneksi sama sekali.', 'cat' => $net, 'prio' => Priority::MEDIUM, 'status' => $C, 'by' => 'user', 'to' => 'rina.support', 'ago' => 500, 'res' => 12],
            ['subject' => 'Instalasi aplikasi akuntansi', 'desc' => 'Mohon instalasi dan konfigurasi aplikasi akuntansi di PC staf baru.', 'cat' => $sw, 'prio' => Priority::HIGH, 'status' => $C, 'by' => 'andi', 'to' => 'support', 'ago' => 600, 'res' => 9],
            ['subject' => 'Upgrade RAM laptop', 'desc' => 'Laptop terasa sangat lambat saat membuka banyak aplikasi. Mohon dicek kemungkinan upgrade RAM.', 'cat' => $hw, 'prio' => Priority::MEDIUM, 'status' => $C, 'by' => 'siti', 'to' => 'rina.support', 'ago' => 700, 'res' => 22],
            ['subject' => 'Aplikasi POS tidak bisa transaksi', 'desc' => 'Transaksi gagal tersimpan di aplikasi POS sehingga antrean pelanggan menumpuk.', 'cat' => $sw, 'prio' => Priority::URGENT, 'status' => $C, 'by' => 'maya', 'to' => 'support', 'ago' => 650, 'res' => 5],
        ];
    }
}
