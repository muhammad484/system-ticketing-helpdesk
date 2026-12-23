@extends('layouts.app')

@section('title', 'Dashboard - Tolong Aku')

@section('content')
    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 max-w-4xl mx-auto mb-8">
        <div class="bg-blue-500 text-white rounded-2xl py-4 px-6 flex items-center justify-center gap-3 shadow-sm">
            <span class="text-2xl font-bold">{{ $stats['total'] ?? 17 }}</span>
            <span class="text-lg">Total</span>
        </div>
        <div class="bg-rose-600 text-white rounded-2xl py-4 px-6 flex items-center justify-center gap-3 shadow-sm">
            <span class="text-2xl font-bold">{{ $stats['open'] ?? 6 }}</span>
            <span class="text-lg">Open</span>
        </div>
        <div class="bg-amber-500 text-white rounded-2xl py-4 px-6 flex items-center justify-center gap-3 shadow-sm">
            <span class="text-2xl font-bold">{{ $stats['in_progress'] ?? 8 }}</span>
            <span class="text-lg">In Progress</span>
        </div>
        <div class="bg-green-500 text-white rounded-2xl py-4 px-6 flex items-center justify-center gap-3 shadow-sm">
            <span class="text-2xl font-bold">{{ $stats['finish'] ?? 6 }}</span>
            <span class="text-lg">Finish</span>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <div class="bg-white p-5 rounded-xl border border-gray-100 shadow-sm">
            <h3 class="text-center font-semibold text-sm mb-3">Bar Chart</h3>
            <canvas id="barChart" height="160"></canvas>
        </div>
        <div class="bg-white p-5 rounded-xl border border-gray-100 shadow-sm">
            <h3 class="text-center font-semibold text-sm mb-3">Trend Tiket Bulanan</h3>
            <canvas id="lineChart" height="160"></canvas>
        </div>
    </div>

    <!-- Tiket Terbaru -->
    <div class="bg-gray-200/70 rounded-2xl p-6">
        <h2 class="text-center text-lg font-medium mb-4">Tiket Terbaru</h2>

        <div class="space-y-3">
            @php
                $tickets = $latestTickets ?? [
                    [
                        'id' => 1,
                        'title' => '1. Perbaikan PC',
                        'date' => '19 Februari 2025',
                        'priority' => 'Urgent',
                        'status' => 'Open',
                    ],
                    [
                        'id' => 2,
                        'title' => '2. Perbaikan PC',
                        'date' => '18 Februari 2025',
                        'priority' => 'High',
                        'status' => 'Open',
                    ],
                    [
                        'id' => 3,
                        'title' => '3. Perbaikan PC',
                        'date' => '18 Februari 2025',
                        'priority' => 'High',
                        'status' => 'Open',
                    ],
                ];
            @endphp

            @foreach ($tickets as $ticket)
                <div
                    class="bg-gray-300 rounded-full px-5 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <span class="font-medium text-sm text-gray-800 sm:w-1/3">{{ $ticket['title'] }}</span>
                    <span class="text-sm text-gray-700 sm:w-1/3">{{ $ticket['date'] }}</span>
                    <div class="flex items-center gap-2 sm:justify-end sm:w-1/3">
                        <span class="bg-red-600 text-white text-xs px-3 py-1 rounded-full font-medium">
                            {{ $ticket['priority'] }}
                        </span>
                        <span class="bg-red-600 text-white text-xs px-3 py-1 rounded-full font-medium">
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
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        new Chart(document.getElementById('barChart'), {
            type: 'bar',
            data: {
                labels: ['A', 'B', 'C', 'D'],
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
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                datasets: [{
                    label: 'Rata-rata',
                    data: [10, 12, 15, 20, 25, 28, 30, 29, 26, 22, 16, 12],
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
@endpush
