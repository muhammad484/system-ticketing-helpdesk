@extends('layouts.app')

@section('title', 'Dashboard - Tolong Aku')

@section('content')
    {{-- Placeholder role sementara (admin | it_support | user) sampai ada autentikasi --}}
    @php $role = $role ?? 'admin'; @endphp

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="bg-blue-500 text-white rounded-2xl py-4 px-6 flex items-center justify-center gap-3 shadow-sm">
            <span class="text-2xl font-bold">{{ $stats['total'] ?? 17 }}</span>
            <span class="text-lg">Total Tiket</span>
        </div>
        <div class="bg-rose-600 text-white rounded-2xl py-4 px-6 flex items-center justify-center gap-3 shadow-sm">
            <span class="text-2xl font-bold">{{ $stats['open'] ?? 6 }}</span>
            <span class="text-lg">Perlu Ditangani</span>
        </div>
        <div class="bg-amber-500 text-white rounded-2xl py-4 px-6 flex items-center justify-center gap-3 shadow-sm">
            <span class="text-2xl font-bold">{{ $stats['in_progress'] ?? 8 }}</span>
            <span class="text-lg">Sedang Dikerjakan</span>
        </div>
        <div class="bg-green-500 text-white rounded-2xl py-4 px-6 flex items-center justify-center gap-3 shadow-sm">
            <span class="text-2xl font-bold">{{ $stats['resolved'] ?? 6 }}</span>
            <span class="text-lg">Selesai</span>
        </div>
    </div>

    <!-- Charts Section (khusus admin/teknisi) -->
    @if ($role !== 'user')
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <div class="bg-white p-5 rounded-xl border border-gray-100 shadow-sm">
            <h3 class="text-center font-semibold text-sm mb-3">Distribusi Tiket per Kategori</h3>
            <canvas id="barChart" height="160"></canvas>
        </div>
        <div class="bg-white p-5 rounded-xl border border-gray-100 shadow-sm">
            <h3 class="text-center font-semibold text-sm mb-3">Tren Laporan Masuk (30 Hari Terakhir)</h3>
            <canvas id="lineChart" height="160"></canvas>
        </div>
    </div>

    @endif

    <!-- Tiket Terbaru -->
    <div class="bg-gray-200/70 rounded-2xl p-6">
        <h2 class="text-center text-lg font-medium mb-1">Tiket Terbaru Perlu Perhatian</h2>
        <p class="text-center text-xs text-gray-600 mb-4">5 tiket terbaru yang membutuhkan penanganan segera.</p>

        <div class="space-y-3">
            @php
                $tickets = $latestTickets ?? [
                    ['id' => 'TKT-20250219-0004', 'title' => 'Perbaikan PC Lab 2', 'date' => '19 Februari 2025', 'priority' => 'Urgent', 'status' => 'Open'],
                    ['id' => 'TKT-20250218-0003', 'title' => 'Koneksi WiFi Putus', 'date' => '18 Februari 2025', 'priority' => 'High', 'status' => 'In Progress'],
                    ['id' => 'TKT-20250218-0002', 'title' => 'Install Ulang Windows', 'date' => '18 Februari 2025', 'priority' => 'Medium', 'status' => 'Pending'],
                    ['id' => 'TKT-20250217-0001', 'title' => 'Printer Tidak Terdeteksi', 'date' => '17 Februari 2025', 'priority' => 'High', 'status' => 'Open'],
                    ['id' => 'TKT-20250216-0001', 'title' => 'Ganti Tinta Scanner', 'date' => '16 Februari 2025', 'priority' => 'Low', 'status' => 'Open'],
                ];
                $priorityColors = [
                    'Urgent' => 'bg-red-600 text-white',
                    'High' => 'bg-orange-500 text-white',
                    'Medium' => 'bg-amber-400 text-gray-900',
                    'Low' => 'bg-blue-500 text-white',
                ];
                $statusColors = [
                    'Open' => 'bg-rose-600 text-white',
                    'In Progress' => 'bg-amber-500 text-white',
                    'Pending' => 'bg-gray-500 text-white',
                    'Resolved' => 'bg-green-600 text-white',
                    'Closed' => 'bg-gray-800 text-white',
                ];
            @endphp

            @foreach ($tickets as $ticket)
                <div
                    class="bg-gray-300 rounded-full px-5 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <span class="font-medium text-sm text-gray-800 sm:w-1/3">{{ $loop->iteration }}. {{ $ticket['title'] }}</span>
                    <span class="text-sm text-gray-700 sm:w-1/3">{{ $ticket['date'] }}</span>
                    <div class="flex items-center gap-2 sm:justify-end sm:w-1/3">
                        <span class="{{ $priorityColors[$ticket['priority']] ?? 'bg-gray-500 text-white' }} text-xs px-3 py-1 rounded-full font-medium">
                            {{ $ticket['priority'] }}
                        </span>
                        <span class="{{ $statusColors[$ticket['status']] ?? 'bg-gray-500 text-white' }} text-xs px-3 py-1 rounded-full font-medium">
                            {{ $ticket['status'] }}
                        </span>
                        <a href="{{ url('/tickets/' . $ticket['id']) }}"
                            class="w-7 h-7 bg-black text-white rounded-full flex items-center justify-center hover:bg-gray-800 transition ml-2">
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection

@push('scripts')
    @if (($role ?? 'admin') !== 'user')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        new Chart(document.getElementById('barChart'), {
            type: 'bar',
            data: {
                labels: ['Jaringan & Internet', 'Hardware/PC/Laptop', 'Software/Aplikasi', 'Printer/Scanner'],
                datasets: [{
                    label: 'Jumlah Tiket',
                    data: [10, 16, 28, 13],
                    backgroundColor: '#3b82f6'
                }]
            },
            options: {
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });

        new Chart(document.getElementById('lineChart'), {
            type: 'line',
            data: {
                labels: Array.from({ length: 30 }, (_, i) => {
                    const d = new Date();
                    d.setDate(d.getDate() - (29 - i));
                    return d.getDate() + '/' + (d.getMonth() + 1);
                }),
                datasets: [{
                    label: 'Tiket Masuk',
                    data: [2,1,3,0,4,2,1,3,5,2,1,0,2,4,3,2,1,3,2,5,4,2,1,0,3,2,4,3,2,1],
                    borderColor: '#2563eb',
                    tension: 0.3,
                    fill: false
                }]
            },
            options: {
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    </script>
    @endif
@endpush
