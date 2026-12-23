@extends('layouts.app')

@section('title', 'Detail Tiket - Tolong Aku')

@section('content')
    @php
        // Placeholder sementara sampai ada autentikasi & model.
        // $role: admin | it_support | user
        $role = $role ?? 'admin';

        $ticket = $ticket ?? [
            'code' => 'TKT-20250219-0004',
            'category' => 'Hardware/PC/Laptop',
            'priority' => 'Urgent',
            'status' => 'In Progress',
            'assigned' => 'Budi Santoso',
            'created_at' => now()->subMinutes(133),
            'resolved_at' => null,
        ];

        // Target SLA (jam) berdasarkan prioritas
        $slaTargets = ['Urgent' => 4, 'High' => 8, 'Medium' => 24, 'Low' => 48];
        $slaHours = $slaTargets[$ticket['priority']] ?? 24;
        $deadline = $ticket['created_at']->copy()->addHours($slaHours);

        $priorityColors = [
            'Urgent' => 'bg-red-600 text-white',
            'High' => 'bg-orange-500 text-white',
            'Medium' => 'bg-amber-400 text-gray-900',
            'Low' => 'bg-blue-500 text-white',
        ];
        $statuses = ['Open', 'In Progress', 'Pending', 'Resolved', 'Closed'];
        $isClosed = $ticket['status'] === 'Closed';
        $canManage = in_array($role, ['admin', 'it_support']) && !$isClosed;
    @endphp

    <!-- Breadcrumb -->
    <div class="text-sm text-gray-600 mb-4">
        <a href="{{ url('/tickets') }}" class="hover:underline">Tiket</a>
        <span class="mx-1">&rarr;</span>
        <span class="font-medium text-gray-800">Detail Tiket #{{ $ticket['code'] }}</span>
    </div>

    @if ($isClosed)
        <div class="mb-4 bg-gray-800 text-white text-sm rounded-xl px-4 py-3">
            <i class="fa-solid fa-lock mr-1"></i> Tiket ini sudah <strong>Closed</strong> dan bersifat read-only.
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <!-- Kolom Kiri (Detail Kendala + Diskusi) -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Card Detail Kendala -->
            <div class="bg-gray-300/80 rounded-2xl p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-4 border-b border-gray-800">
                    <h2 class="font-bold text-gray-900">Detail Kendala</h2>
                    <div class="flex items-center gap-2">
                        <span class="bg-blue-500 text-white text-xs px-3 py-1 rounded-full">
                            Kategori: {{ $ticket['category'] }}
                        </span>
                        <span class="{{ $priorityColors[$ticket['priority']] ?? 'bg-gray-500 text-white' }} text-xs px-3 py-1 rounded-full">
                            Prioritas: {{ $ticket['priority'] }}
                        </span>
                    </div>
                </div>

                <div class="mb-4">
                    <h3 class="font-semibold text-sm mb-1">Deskripsi</h3>
                    <p class="text-sm text-gray-800 leading-relaxed">
                        Komputer tidak bisa menyala setelah terjadi pemadaman listrik mendadak di ruang lab. Sudah dicoba
                        mengganti kabel power namun lampu indikator tetap mati.
                    </p>
                </div>

                <div>
                    <h3 class="font-semibold text-sm mb-2">Lampiran</h3>
                    <img src="https://via.placeholder.com/120" alt="Lampiran Kerusakan"
                        class="w-28 h-28 object-cover rounded-lg border border-gray-400">
                </div>
            </div>

            <!-- Card Diskusi -->
            <div class="bg-gray-300/80 rounded-2xl p-6">
                <h2 class="font-bold text-gray-900 pb-3 mb-4 border-b border-gray-800">Diskusi (2)</h2>

                <div class="space-y-4 mb-5">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-full bg-black text-white flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-user text-xs"></i>
                        </div>
                        <div class="text-sm">
                            <p><span class="font-bold">Andi Purnama</span> (User) <span class="text-xs text-gray-600">3 Jam
                                    yang lalu</span></p>
                            <p class="text-gray-800">Mohon segera dicek ya mas, PC ini dipakai untuk input data.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-full bg-black text-white flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-user text-xs"></i>
                        </div>
                        <div class="text-sm">
                            <p><span class="font-bold">Budi Santoso</span> (Teknisi) <span class="text-xs text-gray-600">30
                                    Menit yang lalu</span></p>
                            <p class="text-gray-800">Siap pak, saya sedang menuju lokasi untuk pengecekan power supply.</p>
                            <img src="https://via.placeholder.com/96" alt="Lampiran komentar"
                                class="w-24 h-24 object-cover rounded-lg border border-gray-400 mt-2">
                        </div>
                    </div>
                </div>

                <!-- Input Komentar -->
                @if ($isClosed)
                    <p class="text-xs text-gray-700 italic">Diskusi ditutup karena tiket sudah Closed.</p>
                @else
                    <form action="#" method="POST" enctype="multipart/form-data" class="space-y-2">
                        @csrf
                        <div class="relative">
                            <input type="text" name="comment" required placeholder="Tulis pesan diskusi..."
                                class="w-full bg-white rounded-full py-2.5 pl-4 pr-12 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <button type="submit"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-black hover:text-blue-600 transition">
                                <i class="fa-solid fa-paper-plane"></i>
                            </button>
                        </div>
                        <label class="flex items-center gap-2 text-xs text-gray-700 cursor-pointer">
                            <i class="fa-solid fa-paperclip"></i>
                            <span>Lampirkan foto (JPG/PNG, maks. 2 MB)</span>
                            <input type="file" name="attachment" accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                                class="text-xs">
                        </label>
                    </form>
                @endif
            </div>
        </div>

        <!-- Kolom Kanan (Panel Kontrol) -->
        <div class="bg-gray-300/80 rounded-2xl p-6">
            <h2 class="text-center font-bold text-gray-900 pb-3 mb-4 border-b border-gray-800">
                Panel Kontrol Status
            </h2>

            <!-- Status Tiket -->
            <div class="mb-5">
                <label class="block font-bold text-sm mb-2">Status Tiket</label>
                @if ($canManage)
                    <form action="#" method="POST" class="flex items-center gap-2">
                        @csrf
                        @method('PATCH')
                        <select name="status"
                            class="flex-1 bg-white border border-gray-400 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                            @foreach ($statuses as $status)
                                <option value="{{ $status }}" {{ $ticket['status'] === $status ? 'selected' : '' }}>
                                    {{ $status }}</option>
                            @endforeach
                        </select>
                        <button type="submit"
                            class="bg-blue-600 text-white text-sm font-medium px-4 py-1.5 rounded-lg hover:bg-blue-700 transition">
                            Update
                        </button>
                    </form>
                    <p class="text-[11px] text-gray-700 mt-1">Catatan teknis/solusi dapat ditulis lewat kolom diskusi.</p>
                @else
                    <span class="inline-block bg-white border border-gray-400 rounded-lg px-3 py-1.5 text-sm font-medium">
                        {{ $ticket['status'] }}
                    </span>
                    @if ($role === 'user' && !$isClosed)
                        <p class="text-[11px] text-gray-700 mt-1">Status hanya dapat diubah oleh teknisi. Sampaikan keluhan
                            lanjutan lewat kolom diskusi.</p>
                    @endif
                @endif
            </div>

            <!-- Teknisi -->
            <div class="mb-5">
                <h3 class="font-bold text-sm mb-2">Teknisi</h3>
                @if ($ticket['assigned'])
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full bg-black text-white flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-user text-xs"></i>
                        </div>
                        <div class="text-xs">
                            <p class="font-bold text-gray-900">{{ $ticket['assigned'] }}</p>
                            <p class="text-gray-700">IT Support</p>
                        </div>
                    </div>
                @else
                    <p class="text-xs text-gray-700 italic">Belum ditugaskan.</p>
                @endif

                @if ($canManage)
                    {{-- Ambil alih tiket (IT Support) --}}
                    @if ($role === 'it_support' && !$ticket['assigned'])
                        <form action="#" method="POST" class="mt-3">
                            @csrf
                            <button type="submit"
                                class="w-full bg-emerald-600 text-white text-sm font-medium px-4 py-1.5 rounded-lg hover:bg-emerald-700 transition">
                                <i class="fa-solid fa-hand mr-1"></i> Ambil Alih Tiket
                            </button>
                        </form>
                    @endif

                    {{-- Penugasan teknisi (Admin) --}}
                    @if ($role === 'admin')
                        <form action="#" method="POST" class="flex items-center gap-2 mt-3">
                            @csrf
                            @method('PATCH')
                            <select name="assigned_id"
                                class="flex-1 bg-white border border-gray-400 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="" disabled>Pilih teknisi</option>
                                <option value="1" selected>Budi Santoso</option>
                                <option value="2">Andi Wijaya</option>
                            </select>
                            <button type="submit"
                                class="bg-blue-600 text-white text-sm font-medium px-4 py-1.5 rounded-lg hover:bg-blue-700 transition">
                                Tugaskan
                            </button>
                        </form>
                    @endif
                @endif
            </div>

            <!-- SLA & Durasi -->
            <div class="mb-5">
                <h3 class="font-bold text-sm mb-2">SLA & Durasi</h3>
                <div id="slaBox" data-created="{{ $ticket['created_at']->toIso8601String() }}"
                    data-resolved="{{ $ticket['resolved_at'] ? $ticket['resolved_at']->toIso8601String() : '' }}"
                    data-target-hours="{{ $slaHours }}">
                    <div class="flex justify-between text-xs mb-1">
                        <span>Durasi: <strong id="slaElapsed">-</strong></span>
                        <span id="slaPercent">0%</span>
                    </div>
                    <div class="w-full bg-white h-3 rounded-full overflow-hidden">
                        <div id="slaBar" class="bg-indigo-400 h-full rounded-full transition-all" style="width: 0%"></div>
                    </div>
                    <p class="text-xs text-gray-700 mt-1" id="slaRemaining">-</p>
                </div>
                <p class="text-xs text-gray-700 mt-1">
                    Target {{ $ticket['priority'] }}: maks. {{ $slaHours }} jam
                    (selesai sebelum {{ $deadline->format('d M Y, H:i') }} WIB)
                </p>
            </div>

            <!-- Riwayat Aktivitas -->
            <div>
                <h3 class="font-bold text-sm mb-3">Riwayat Aktivitas</h3>
                <ol class="relative border-l border-red-500 ml-2 space-y-3 text-xs">
                    @foreach ([
        ['19 Feb 2025 09:56', 'Tiket dibuat oleh Andi Purnama'],
        ['19 Feb 2025 12:31', 'Ditugaskan ke teknisi Budi Santoso oleh admin (Rina)'],
        ['19 Feb 2025 12:45', 'Status diubah Open menjadi In Progress oleh teknisi (Budi Santoso)'],
    ] as $log)
                        <li class="pl-4 relative">
                            <span class="absolute -left-[5px] top-1 w-2 h-2 rounded-full bg-red-600"></span>
                            <span class="block text-gray-700">{{ $log[0] }}</span>
                            {{ $log[1] }}
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function() {
            const box = document.getElementById('slaBox');
            const created = new Date(box.dataset.created);
            const resolved = box.dataset.resolved ? new Date(box.dataset.resolved) : null;
            const targetMs = parseFloat(box.dataset.targetHours) * 3600 * 1000;

            const fmt = (ms) => {
                const abs = Math.abs(ms);
                const h = Math.floor(abs / 3600000);
                const m = Math.floor((abs % 3600000) / 60000);
                const s = Math.floor((abs % 60000) / 1000);
                return `${String(h).padStart(2, '0')}j ${String(m).padStart(2, '0')}m ${String(s).padStart(2, '0')}d`;
            };

            function tick() {
                const end = resolved || new Date();
                const elapsed = end - created;
                const pct = Math.min(100, Math.round(elapsed / targetMs * 100));
                const over = elapsed > targetMs;

                document.getElementById('slaElapsed').textContent = fmt(elapsed);
                document.getElementById('slaPercent').textContent = pct + '%';
                const bar = document.getElementById('slaBar');
                bar.style.width = pct + '%';
                bar.className = 'h-full rounded-full transition-all ' + (over ? 'bg-red-500' : (pct >= 80 ? 'bg-amber-500' : 'bg-indigo-400'));
                document.getElementById('slaRemaining').textContent = over ?
                    'Melewati target SLA ' + fmt(elapsed - targetMs) :
                    fmt(targetMs - elapsed) + ' tersisa';
            }

            tick();
            if (!resolved) setInterval(tick, 1000);
        })();
    </script>
@endpush
