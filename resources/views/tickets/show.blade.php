@extends('layouts.app')

@section('title', 'Detail Tiket - Tolong Aku')

@section('content')
    @php
        // $record (Ticket) dan $role/$can/$nextStatuses/$technicians disediakan TicketController@show.
        $ticket = $record;

        $slaHours = $ticket->priority->slaHours();
        $deadline = $ticket->slaDeadline();

        $priorityColors = [
            'Urgent' => 'bg-red-600 text-white',
            'High' => 'bg-orange-500 text-white',
            'Medium' => 'bg-amber-400 text-gray-900',
            'Low' => 'bg-blue-500 text-white',
        ];
        $isClosed = $ticket->isClosed();
        $roleLabels = ['Admin' => 'Admin', 'IT Support' => 'Teknisi', 'User' => 'User'];
    @endphp

    <!-- Breadcrumb -->
    <div class="text-sm text-gray-600 mb-4">
        <a href="{{ route('tickets.index') }}" class="hover:underline">Tiket</a>
        <span class="mx-1">&rarr;</span>
        <span class="font-medium text-gray-800">Detail Tiket #{{ $ticket->ticket_code }}</span>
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
                            Kategori: {{ $ticket->category->categories }}
                        </span>
                        <span class="{{ $priorityColors[$ticket->priority->priority] ?? 'bg-gray-500 text-white' }} text-xs px-3 py-1 rounded-full">
                            Prioritas: {{ $ticket->priority->priority }}
                        </span>
                    </div>
                </div>

                <div class="mb-4">
                    <h3 class="font-semibold text-sm mb-1">{{ $ticket->subject }}</h3>
                    <p class="text-xs text-gray-700">
                        Dilaporkan oleh <strong>{{ $ticket->user->name }}</strong>
                        ({{ $ticket->user->department->department }}) &middot;
                        {{ $ticket->created_at->translatedFormat('d M Y H:i') }}
                    </p>
                </div>

                <div class="mb-4">
                    <h3 class="font-semibold text-sm mb-1">Deskripsi</h3>
                    <p class="text-sm text-gray-800 leading-relaxed whitespace-pre-line">{{ $ticket->description }}</p>
                </div>

                <div>
                    <h3 class="font-semibold text-sm mb-2">Lampiran</h3>
                    @if ($ticket->attachment)
                        <a href="{{ Storage::disk('public')->url($ticket->attachment) }}" target="_blank" rel="noopener">
                            <img src="{{ Storage::disk('public')->url($ticket->attachment) }}" alt="Lampiran kendala"
                                class="w-28 h-28 object-cover rounded-lg border border-gray-400">
                        </a>
                    @else
                        <p class="text-xs text-gray-700 italic">Tidak ada lampiran.</p>
                    @endif
                </div>
            </div>

            <!-- Card Diskusi -->
            <div class="bg-gray-300/80 rounded-2xl p-6">
                <h2 class="font-bold text-gray-900 pb-3 mb-4 border-b border-gray-800">Diskusi ({{ $ticket->comments->count() }})</h2>

                <div class="space-y-4 mb-5">
                    @forelse ($ticket->comments as $comment)
                        <div class="flex items-start gap-3">
                            <div class="w-8 h-8 rounded-full bg-black text-white flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-user text-xs"></i>
                            </div>
                            <div class="text-sm min-w-0">
                                <p><span class="font-bold">{{ $comment->user->name }}</span>
                                    ({{ $roleLabels[$comment->user->role->role] ?? $comment->user->role->role }})
                                    <span class="text-xs text-gray-600">{{ $comment->created_at->diffForHumans() }}</span></p>
                                <p class="text-gray-800 whitespace-pre-line break-words">{{ $comment->message }}</p>
                                @if ($comment->attachment)
                                    <a href="{{ Storage::disk('public')->url($comment->attachment) }}" target="_blank" rel="noopener">
                                        <img src="{{ Storage::disk('public')->url($comment->attachment) }}" alt="Lampiran komentar"
                                            class="w-24 h-24 object-cover rounded-lg border border-gray-400 mt-2">
                                    </a>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-gray-700 italic">Belum ada diskusi.</p>
                    @endforelse
                </div>

                <!-- Input Komentar -->
                @if (! $can['comment'])
                    <p class="text-xs text-gray-700 italic">Diskusi ditutup karena tiket sudah Closed.</p>
                @else
                    <form action="{{ route('tickets.comments.store', $ticket) }}" method="POST" enctype="multipart/form-data" class="space-y-2">
                        @csrf
                        <div class="relative">
                            <input type="text" name="comment" required maxlength="2000" placeholder="Tulis pesan diskusi..."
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
                @if ($can['updateStatus'])
                    <form action="{{ route('tickets.status.update', $ticket) }}" method="POST" class="flex items-center gap-2">
                        @csrf
                        @method('PATCH')
                        <select name="status"
                            class="flex-1 bg-white border border-gray-400 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                            {{-- Hanya status saat ini dan transisi yang sah (PRD bagian 3). --}}
                            <option value="{{ $ticket->status->status }}" selected>{{ $ticket->status->status }}</option>
                            @foreach ($nextStatuses as $status)
                                <option value="{{ $status }}">{{ $status }}</option>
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
                        {{ $ticket->status->status }}
                    </span>
                    @if ($role === 'user' && ! $isClosed)
                        <p class="text-[11px] text-gray-700 mt-1">Status hanya dapat diubah oleh teknisi. Sampaikan keluhan
                            lanjutan lewat kolom diskusi.</p>
                    @endif
                @endif
            </div>

            <!-- Teknisi -->
            <div class="mb-5">
                <h3 class="font-bold text-sm mb-2">Teknisi</h3>
                @if ($ticket->assignee)
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full bg-black text-white flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-user text-xs"></i>
                        </div>
                        <div class="text-xs">
                            <p class="font-bold text-gray-900">{{ $ticket->assignee->name }}</p>
                            <p class="text-gray-700">{{ $ticket->assignee->role->role }}</p>
                        </div>
                    </div>
                @else
                    <p class="text-xs text-gray-700 italic">Belum ditugaskan.</p>
                @endif

                @if ($can['takeOver'] || $can['assign'])
                    {{-- Ambil alih tiket (IT Support) --}}
                    @if ($can['takeOver'])
                        <form action="{{ route('tickets.take-over', $ticket) }}" method="POST" class="mt-3">
                            @csrf
                            <button type="submit"
                                class="w-full bg-emerald-600 text-white text-sm font-medium px-4 py-1.5 rounded-lg hover:bg-emerald-700 transition">
                                <i class="fa-solid fa-hand mr-1"></i> Ambil Alih Tiket
                            </button>
                        </form>
                    @endif

                    {{-- Penugasan teknisi (Admin) --}}
                    @if ($can['assign'])
                        <form action="{{ route('tickets.assignee.update', $ticket) }}" method="POST" class="flex items-center gap-2 mt-3">
                            @csrf
                            @method('PATCH')
                            <select name="assigned_id"
                                class="flex-1 bg-white border border-gray-400 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="" disabled @selected(! $ticket->assigned_id)>Pilih teknisi</option>
                                @foreach ($technicians as $technician)
                                    <option value="{{ $technician->id_user }}" @selected($ticket->assigned_id === $technician->id_user)>
                                        {{ $technician->name }}</option>
                                @endforeach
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
                <div id="slaBox" data-created="{{ $ticket->created_at->toIso8601String() }}"
                    data-resolved="{{ $ticket->resolved_at?->toIso8601String() }}"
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
                    Target {{ $ticket->priority->priority }}: maks. {{ $slaHours }} jam
                    (selesai sebelum {{ $deadline->format('d M Y, H:i') }} WIB)
                </p>
            </div>

            <!-- Riwayat Aktivitas -->
            <div>
                <h3 class="font-bold text-sm mb-3">Riwayat Aktivitas</h3>
                <ol class="relative border-l border-red-500 ml-2 space-y-3 text-xs">
                    @foreach ($ticket->logs as $log)
                        <li class="pl-4 relative">
                            <span class="absolute -left-[5px] top-1 w-2 h-2 rounded-full bg-red-600"></span>
                            <span class="block text-gray-700">{{ $log->created_at->translatedFormat('d M Y H:i') }}</span>
                            {{ $log->action }}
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
