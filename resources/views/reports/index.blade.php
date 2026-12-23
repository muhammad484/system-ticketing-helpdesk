@extends('layouts.app')

@section('title', 'Laporan & Rekap - Tolong Aku')

@section('content')
    <!-- Header Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Laporan & Rekap Progres</h1>
            <p class="text-sm text-gray-600">Rekap tiket yang sudah selesai (Resolved/Closed) berdasarkan rentang tanggal.</p>
        </div>
        <a href="{{ route('reports.export.pdf', ['start' => request('start', date('Y-m-01')), 'end' => request('end', date('Y-m-d'))]) }}"
            class="inline-flex items-center justify-center gap-2 bg-red-600 text-white text-sm font-semibold px-4 py-2.5 rounded-xl hover:bg-red-700 transition shadow-sm">
            <i class="fa-solid fa-file-pdf"></i>
            <span>Unduh PDF</span>
        </a>
    </div>

    <!-- Filter Periode (Rentang Tanggal) -->
    <div class="bg-white border border-gray-200 rounded-2xl p-5 mb-6 shadow-sm">
        <form action="{{ route('reports.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <div>
                <label for="startInput" class="block text-xs font-semibold text-gray-700 mb-1">Dari Tanggal</label>
                <input type="date" id="startInput" name="start" value="{{ request('start', date('Y-m-01')) }}"
                    class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label for="endInput" class="block text-xs font-semibold text-gray-700 mb-1">Sampai Tanggal</label>
                <input type="date" id="endInput" name="end" value="{{ request('end', date('Y-m-d')) }}"
                    class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="flex gap-2">
                <button type="submit"
                    class="px-5 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition">
                    <i class="fa-solid fa-filter mr-1"></i> Tampilkan
                </button>
                <a href="{{ route('reports.index') }}"
                    class="px-4 py-2 bg-gray-200 text-gray-800 text-sm font-medium rounded-lg hover:bg-gray-300 transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Summary Cards Rekap Selesai -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-green-500 text-white rounded-2xl p-5 shadow-sm">
            <p class="text-xs uppercase tracking-wider opacity-90">Total Tiket Selesai</p>
            <p class="text-3xl font-bold mt-1">{{ $summary['total_finished'] ?? 12 }}</p>
        </div>
        <div class="bg-blue-500 text-white rounded-2xl p-5 shadow-sm">
            <p class="text-xs uppercase tracking-wider opacity-90">Rata-rata Waktu Penyelesaian</p>
            <p class="text-3xl font-bold mt-1">{{ $summary['avg_resolution'] ?? '2j 15m' }}</p>
        </div>
        <div class="bg-indigo-500 text-white rounded-2xl p-5 shadow-sm">
            <p class="text-xs uppercase tracking-wider opacity-90">Periode Laporan</p>
            <p class="text-xl font-bold mt-2">
                {{ \Carbon\Carbon::parse(request('start', date('Y-m-01')))->translatedFormat('d M Y') }}
                &ndash;
                {{ \Carbon\Carbon::parse(request('end', date('Y-m-d')))->translatedFormat('d M Y') }}
            </p>
        </div>
    </div>

    <!-- Tabel Rekap Progres Selesai -->
    <div class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm overflow-x-auto">
        <h2 class="text-base font-bold text-gray-900 mb-4">Daftar Tiket Selesai</h2>
        <table id="reportsTable" class="w-full text-sm text-left text-gray-700">
            <thead class="text-xs text-gray-700 uppercase bg-gray-100">
                <tr>
                    <th class="px-4 py-3 rounded-tl-lg">No</th>
                    <th class="px-4 py-3">Kode Tiket</th>
                    <th class="px-4 py-3">Judul Kendala</th>
                    <th class="px-4 py-3">Kategori</th>
                    <th class="px-4 py-3">Prioritas</th>
                    <th class="px-4 py-3">Teknisi</th>
                    <th class="px-4 py-3">Tanggal Selesai</th>
                    <th class="px-4 py-3 rounded-tr-lg">Durasi</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $completedTickets = $completedTickets ?? [
                        [
                            'code' => 'TKT-20250219-0004',
                            'title' => 'Perbaikan PC Lab 2',
                            'category' => 'Hardware/PC/Laptop',
                            'priority' => 'Urgent',
                            'technician' => 'Budi Santoso',
                            'finished_at' => '2025-02-19 13:45',
                            'duration' => '2j 10m',
                        ],
                        [
                            'code' => 'TKT-20250218-0002',
                            'title' => 'Install Ulang Windows',
                            'category' => 'Software/Aplikasi',
                            'priority' => 'Medium',
                            'technician' => 'Andi Wijaya',
                            'finished_at' => '2025-02-18 15:20',
                            'duration' => '1j 40m',
                        ],
                        [
                            'code' => 'TKT-20250217-0001',
                            'title' => 'Ganti Tinta Printer',
                            'category' => 'Hardware/PC/Laptop',
                            'priority' => 'Low',
                            'technician' => 'Budi Santoso',
                            'finished_at' => '2025-02-17 10:15',
                            'duration' => '0j 35m',
                        ],
                    ];
                @endphp

                @foreach ($completedTickets as $index => $item)
                    <tr class="border-b border-gray-100 hover:bg-gray-50">
                        <td class="px-4 py-3">{{ $index + 1 }}</td>
                        <td class="px-4 py-3 font-medium text-gray-900">{{ $item['code'] }}</td>
                        <td class="px-4 py-3">{{ $item['title'] }}</td>
                        <td class="px-4 py-3">{{ $item['category'] }}</td>
                        <td class="px-4 py-3">
                            @php
                                $pc = match ($item['priority']) {
                                    'Urgent' => 'bg-red-600 text-white',
                                    'High' => 'bg-orange-500 text-white',
                                    'Medium' => 'bg-amber-400 text-gray-900',
                                    default => 'bg-blue-500 text-white',
                                };
                            @endphp
                            <span class="px-2.5 py-1 rounded-full text-xs font-medium {{ $pc }}">
                                {{ $item['priority'] }}
                            </span>
                        </td>
                        <td class="px-4 py-3">{{ $item['technician'] }}</td>
                        <td class="px-4 py-3">{{ $item['finished_at'] }}</td>
                        <td class="px-4 py-3 font-medium">{{ $item['duration'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection

@push('scripts')
    <link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.min.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>

    <script>
        $(document).ready(function() {
            $('#reportsTable').DataTable({
                language: {
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ laporan",
                    infoEmpty: "Tidak ada data",
                    zeroRecords: "Data rekap tidak ditemukan",
                    paginate: {
                        first: "Awal",
                        last: "Akhir",
                        next: "Berikutnya",
                        previous: "Sebelumnya"
                    }
                }
            });
        });
    </script>
@endpush
