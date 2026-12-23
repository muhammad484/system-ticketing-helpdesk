@extends('layouts.app')

@section('title', 'Daftar Ticket - Tolong Aku')

@section('content')
    <!-- Header Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Daftar Ticket</h1>
            <p class="text-sm text-gray-600">Kelola dan pantau semua laporan kendala yang masuk.</p>
        </div>
        <a href="{{ url('/tickets/create') }}"
            class="inline-flex items-center justify-center gap-2 bg-blue-600 text-white text-sm font-semibold px-4 py-2.5 rounded-xl hover:bg-blue-700 transition">
            <i class="fa-solid fa-plus"></i>
            <span>Buat Ticket</span>
        </a>
    </div>

    <!-- Filter Cepat Status -->
    <div class="flex flex-wrap gap-2 mb-4" id="statusTabs">
        @foreach (['' => 'Semua', 'Open' => 'Open', 'In Progress' => 'In Progress', 'Pending' => 'Pending', 'Resolved' => 'Resolved', 'Closed' => 'Closed'] as $value => $label)
            <button type="button" data-status="{{ $value }}"
                class="status-tab px-4 py-1.5 rounded-full text-sm font-medium border transition {{ $value === '' ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-100' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <!-- Card Filter (Prioritas, Kategori & Rentang Tanggal) -->
    <div class="bg-white border border-gray-200 rounded-2xl p-5 mb-6 shadow-sm">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
            <div>
                <label for="filterPriority" class="block text-xs font-semibold text-gray-700 mb-1">Prioritas</label>
                <select id="filterPriority"
                    class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua Prioritas</option>
                    <option value="Urgent">Urgent</option>
                    <option value="High">High</option>
                    <option value="Medium">Medium</option>
                    <option value="Low">Low</option>
                </select>
            </div>

            <div>
                <label for="filterCategory" class="block text-xs font-semibold text-gray-700 mb-1">Kategori</label>
                <select id="filterCategory"
                    class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua Kategori</option>
                    <option value="Jaringan & Internet">Jaringan & Internet</option>
                    <option value="Hardware/PC/Laptop">Hardware/PC/Laptop</option>
                    <option value="Software/Aplikasi">Software/Aplikasi</option>
                    <option value="Printer/Scanner">Printer/Scanner</option>
                </select>
            </div>

            <div>
                <label for="filterDateFrom" class="block text-xs font-semibold text-gray-700 mb-1">Dari Tanggal</label>
                <input type="date" id="filterDateFrom"
                    class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label for="filterDateTo" class="block text-xs font-semibold text-gray-700 mb-1">Sampai Tanggal</label>
                <input type="date" id="filterDateTo"
                    class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <button type="button" id="btnResetFilter"
                    class="w-full px-4 py-2 bg-gray-200 text-gray-800 text-sm font-medium rounded-lg hover:bg-gray-300 transition">
                    <i class="fa-solid fa-rotate-left mr-1"></i> Reset Filter
                </button>
            </div>
        </div>
    </div>

    <!-- Card Tabel DataTables -->
    <div class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm overflow-x-auto">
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
                @php
                    $tickets = $tickets ?? [
                        ['code' => 'TKT-20250219-0004', 'title' => 'Perbaikan PC Lab 2', 'category' => 'Hardware/PC/Laptop', 'date' => '2025-02-19', 'priority' => 'Urgent', 'status' => 'Open'],
                        ['code' => 'TKT-20250218-0003', 'title' => 'Koneksi WiFi Putus', 'category' => 'Jaringan & Internet', 'date' => '2025-02-18', 'priority' => 'High', 'status' => 'In Progress'],
                        ['code' => 'TKT-20250218-0002', 'title' => 'Install Ulang Windows', 'category' => 'Software/Aplikasi', 'date' => '2025-02-18', 'priority' => 'Medium', 'status' => 'Pending'],
                        ['code' => 'TKT-20250217-0001', 'title' => 'Ganti Tinta Printer', 'category' => 'Printer/Scanner', 'date' => '2025-02-17', 'priority' => 'Low', 'status' => 'Resolved'],
                        ['code' => 'TKT-20250215-0001', 'title' => 'Scanner Tidak Terdeteksi', 'category' => 'Printer/Scanner', 'date' => '2025-02-15', 'priority' => 'Medium', 'status' => 'Closed'],
                    ];
                @endphp

                @foreach ($tickets as $index => $ticket)
                    <tr class="border-b border-gray-100 hover:bg-gray-50">
                        <td class="px-4 py-3">{{ $index + 1 }}</td>
                        <td class="px-4 py-3 font-medium text-gray-900">{{ $ticket['code'] }}</td>
                        <td class="px-4 py-3">{{ $ticket['title'] }}</td>
                        <td class="px-4 py-3">{{ $ticket['category'] }}</td>
                        <td class="px-4 py-3">{{ $ticket['date'] }}</td>
                        <td class="px-4 py-3">
                            @php
                                $priorityColor = match ($ticket['priority']) {
                                    'Urgent' => 'bg-red-600 text-white',
                                    'High' => 'bg-orange-500 text-white',
                                    'Medium' => 'bg-amber-400 text-gray-900',
                                    default => 'bg-blue-500 text-white',
                                };
                            @endphp
                            <span class="px-2.5 py-1 rounded-full text-xs font-medium {{ $priorityColor }}">
                                {{ $ticket['priority'] }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            @php
                                $statusColor = match ($ticket['status']) {
                                    'Open' => 'bg-rose-100 text-rose-700',
                                    'In Progress' => 'bg-amber-100 text-amber-700',
                                    'Pending' => 'bg-gray-200 text-gray-700',
                                    'Resolved' => 'bg-green-100 text-green-700',
                                    'Closed' => 'bg-gray-800 text-white',
                                    default => 'bg-gray-100 text-gray-700',
                                };
                            @endphp
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $statusColor }}">
                                {{ $ticket['status'] }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <a href="{{ route('tickets.show', $ticket['code']) }}"
                                class="inline-flex items-center gap-1.5 bg-black text-white text-xs font-medium px-3 py-1.5 rounded-lg hover:bg-gray-800 transition">
                                <i class="fa-solid fa-eye"></i>
                                <span>View</span>
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection

@push('scripts')
    <!-- DataTables CSS & JS (jQuery + DataTables CDN) -->
    <link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.min.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>

    <script>
        $(document).ready(function() {
            // Inisialisasi DataTable
            const table = $('#ticketsTable').DataTable({
                language: {
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ ticket",
                    infoEmpty: "Tidak ada data",
                    zeroRecords: "Ticket tidak ditemukan",
                    paginate: {
                        first: "Awal",
                        last: "Akhir",
                        next: "Berikutnya",
                        previous: "Sebelumnya"
                    }
                },
                columnDefs: [{
                        orderable: false,
                        targets: 7
                    } // Nonaktifkan sorting pada kolom Aksi
                ]
            });

            // Filter kolom: Kategori (3), Prioritas (5), Status (6) - exact match via regex
            const exact = (v) => v ? '^' + $.fn.dataTable.util.escapeRegex(v) + '$' : '';

            $('#filterPriority').on('change', function() {
                table.column(5).search(exact($(this).val()), true, false).draw();
            });

            $('#filterCategory').on('change', function() {
                table.column(3).search(exact($(this).val()), true, false).draw();
            });

            // Filter rentang tanggal (kolom Tanggal, index 4, format YYYY-MM-DD)
            $.fn.dataTable.ext.search.push(function(settings, data) {
                if (settings.nTable.id !== 'ticketsTable') return true;
                const from = $('#filterDateFrom').val();
                const to = $('#filterDateTo').val();
                const date = data[4];
                if (from && date < from) return false;
                if (to && date > to) return false;
                return true;
            });
            $('#filterDateFrom, #filterDateTo').on('change', function() {
                table.draw();
            });

            // Tab filter cepat status
            function setActiveTab(btn) {
                $('.status-tab').removeClass('bg-blue-600 text-white border-blue-600')
                    .addClass('bg-white text-gray-700 border-gray-300');
                $(btn).removeClass('bg-white text-gray-700 border-gray-300')
                    .addClass('bg-blue-600 text-white border-blue-600');
            }
            $('.status-tab').on('click', function() {
                setActiveTab(this);
                table.column(6).search(exact($(this).data('status')), true, false).draw();
            });

            // Reset semua filter
            $('#btnResetFilter').on('click', function() {
                $('#filterPriority, #filterCategory, #filterDateFrom, #filterDateTo').val('');
                setActiveTab($('.status-tab[data-status=""]'));
                table.columns().search('');
                table.search('').draw();
            });
        });
    </script>
@endpush
