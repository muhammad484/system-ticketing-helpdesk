@extends('layouts.app')

@section('title', 'Daftar Ticket - Tolong Aku')

@section('content')
    @php
        $activeStatus = $filters['status'] ?? '';
        // Query string tanpa status & halaman, dipakai oleh tab status agar filter lain tetap berlaku.
        $baseQuery = collect($filters)->except('status')->filter()->all();
        $hasFilter = collect($filters)->filter()->isNotEmpty();
    @endphp

    <!-- Header Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Daftar Ticket</h1>
            <p class="text-sm text-gray-600">Kelola dan pantau semua laporan kendala yang masuk.</p>
        </div>
        <a href="{{ route('tickets.create') }}"
            class="inline-flex items-center justify-center gap-2 bg-blue-600 text-white text-sm font-semibold px-4 py-2.5 rounded-xl hover:bg-blue-700 transition">
            <i class="fa-solid fa-plus"></i>
            <span>Buat Ticket</span>
        </a>
    </div>

    <!-- Filter Cepat Status -->
    <div class="flex flex-wrap gap-2 mb-4" id="statusTabs">
        @foreach (['' => 'Semua', 'Open' => 'Open', 'In Progress' => 'In Progress', 'Pending' => 'Pending', 'Resolved' => 'Resolved', 'Closed' => 'Closed'] as $value => $label)
            <a href="{{ route('tickets.index', $value === '' ? $baseQuery : array_merge($baseQuery, ['status' => $value])) }}"
                class="status-tab px-4 py-1.5 rounded-full text-sm font-medium border transition {{ $value === $activeStatus ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-100' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <!-- Card Filter (Pencarian, Prioritas, Kategori & Rentang Tanggal) -->
    <form action="{{ route('tickets.index') }}" method="GET"
        class="bg-white border border-gray-200 rounded-2xl p-5 mb-6 shadow-sm">
        @if ($activeStatus !== '')
            <input type="hidden" name="status" value="{{ $activeStatus }}">
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
            <div class="lg:col-span-2">
                <label for="filterKeyword" class="block text-xs font-semibold text-gray-700 mb-1">Cari</label>
                <input type="search" id="filterKeyword" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100"
                    placeholder="Kode atau judul kendala..."
                    class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label for="filterPriority" class="block text-xs font-semibold text-gray-700 mb-1">Prioritas</label>
                <select id="filterPriority" name="priority_id"
                    class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua Prioritas</option>
                    @foreach ($priorities->sortByDesc('id_priority') as $priority)
                        <option value="{{ $priority->id_priority }}" @selected(($filters['priority_id'] ?? '') == $priority->id_priority)>
                            {{ $priority->priority }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filterCategory" class="block text-xs font-semibold text-gray-700 mb-1">Kategori</label>
                <select id="filterCategory" name="category_id"
                    class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id_categories }}" @selected(($filters['category_id'] ?? '') == $category->id_categories)>
                            {{ $category->categories }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filterDateFrom" class="block text-xs font-semibold text-gray-700 mb-1">Dari Tanggal</label>
                <input type="date" id="filterDateFrom" name="start" value="{{ $filters['start'] ?? '' }}"
                    class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label for="filterDateTo" class="block text-xs font-semibold text-gray-700 mb-1">Sampai Tanggal</label>
                <input type="date" id="filterDateTo" name="end" value="{{ $filters['end'] ?? '' }}"
                    class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
        </div>

        <div class="flex flex-wrap gap-2 mt-4 justify-end">
            @if ($hasFilter)
                <a href="{{ route('tickets.index') }}"
                    class="px-4 py-2 bg-gray-200 text-gray-800 text-sm font-medium rounded-lg hover:bg-gray-300 transition">
                    <i class="fa-solid fa-rotate-left mr-1"></i> Reset Filter
                </a>
            @endif
            <button type="submit"
                class="px-4 py-2 bg-blue-600 text-white text-sm font-semibold rounded-lg hover:bg-blue-700 transition">
                <i class="fa-solid fa-magnifying-glass mr-1"></i> Terapkan
            </button>
        </div>
    </form>

    <!-- Tabel Tiket (pencarian, filter & paginasi diproses di server) -->
    <div class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm">
        <div class="overflow-x-auto">
            <table id="ticketsTable" class="w-full text-sm text-left text-gray-700">
                <thead class="text-xs text-gray-700 uppercase bg-gray-100">
                    <tr>
                        <th class="px-4 py-3 rounded-tl-lg">No</th>
                        <th class="px-4 py-3">Kode Tiket</th>
                        <th class="px-4 py-3">Judul Kendala</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Prioritas</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 rounded-tr-lg text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $ticket)
                        @php
                            $priorityColor = match ($ticket->priority->priority) {
                                'Urgent' => 'bg-red-600 text-white',
                                'High' => 'bg-orange-500 text-white',
                                'Medium' => 'bg-amber-400 text-gray-900',
                                default => 'bg-blue-500 text-white',
                            };
                            $statusColor = match ($ticket->status->status) {
                                'Open' => 'bg-rose-100 text-rose-700',
                                'In Progress' => 'bg-amber-100 text-amber-700',
                                'Pending' => 'bg-gray-200 text-gray-700',
                                'Resolved' => 'bg-green-100 text-green-700',
                                'Closed' => 'bg-gray-800 text-white',
                                default => 'bg-gray-100 text-gray-700',
                            };
                        @endphp
                        <tr class="border-b border-gray-100 hover:bg-gray-50">
                            <td class="px-4 py-3">{{ $records->firstItem() + $loop->index }}</td>
                            <td class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap">{{ $ticket->ticket_code }}</td>
                            <td class="px-4 py-3">{{ $ticket->subject }}</td>
                            <td class="px-4 py-3">{{ $ticket->category->categories }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $ticket->created_at->format('Y-m-d') }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-1 rounded-full text-xs font-medium {{ $priorityColor }}">
                                    {{ $ticket->priority->priority }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold whitespace-nowrap {{ $statusColor }}">
                                    {{ $ticket->status->status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <a href="{{ route('tickets.show', $ticket) }}"
                                    class="inline-flex items-center gap-1.5 bg-black text-white text-xs font-medium px-3 py-1.5 rounded-lg hover:bg-gray-800 transition">
                                    <i class="fa-solid fa-eye"></i>
                                    <span>View</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-gray-500">Ticket tidak ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mt-4 text-sm text-gray-600">
            <p>
                @if ($records->total() > 0)
                    Menampilkan {{ $records->firstItem() }} - {{ $records->lastItem() }} dari {{ $records->total() }} ticket
                @else
                    Tidak ada data
                @endif
            </p>
            {{ $records->links() }}
        </div>
    </div>
@endsection
