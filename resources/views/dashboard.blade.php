@extends('layouts.app')

@section('title', 'Dashboard - Tolong Aku')

@section('content')
    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="bg-blue-500 text-white rounded-2xl py-4 px-6 flex items-center justify-center gap-3 shadow-sm">
            <span class="text-2xl font-bold">{{ $stats['total'] }}</span>
            <span class="text-lg">Total Tiket</span>
        </div>
        <div class="bg-rose-600 text-white rounded-2xl py-4 px-6 flex items-center justify-center gap-3 shadow-sm">
            <span class="text-2xl font-bold">{{ $stats['needs_attention'] }}</span>
            <span class="text-lg">Perlu Ditangani</span>
        </div>
        <div class="bg-amber-500 text-white rounded-2xl py-4 px-6 flex items-center justify-center gap-3 shadow-sm">
            <span class="text-2xl font-bold">{{ $stats['in_progress'] }}</span>
            <span class="text-lg">Sedang Dikerjakan</span>
        </div>
        <div class="bg-green-500 text-white rounded-2xl py-4 px-6 flex items-center justify-center gap-3 shadow-sm">
            <span class="text-2xl font-bold">{{ $stats['done'] }}</span>
            <span class="text-lg">Selesai</span>
        </div>
    </div>

    <!-- Charts Section (khusus admin/teknisi) -->
    @if ($showCharts)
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

            @forelse ($attentionTickets as $ticket)
                <div
                    class="bg-gray-300 rounded-full px-5 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <span class="font-medium text-sm text-gray-800 sm:w-1/3">{{ $loop->iteration }}. {{ $ticket->subject }}</span>
                    <span class="text-sm text-gray-700 sm:w-1/3">{{ $ticket->created_at->translatedFormat('d F Y') }}</span>
                    <div class="flex items-center gap-2 sm:justify-end sm:w-1/3">
                        <span class="{{ $priorityColors[$ticket->priority->priority] ?? 'bg-gray-500 text-white' }} text-xs px-3 py-1 rounded-full font-medium">
                            {{ $ticket->priority->priority }}
                        </span>
                        <span class="{{ $statusColors[$ticket->status->status] ?? 'bg-gray-500 text-white' }} text-xs px-3 py-1 rounded-full font-medium">
                            {{ $ticket->status->status }}
                        </span>
                        <a href="{{ route('tickets.show', $ticket) }}"
                            class="w-7 h-7 bg-black text-white rounded-full flex items-center justify-center hover:bg-gray-800 transition ml-2">
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </a>
                    </div>
                </div>
            @empty
                <p class="text-center text-sm text-gray-600 py-6">Tidak ada tiket yang perlu perhatian saat ini.</p>
            @endforelse
        </div>
    </div>
@endsection

@push('scripts')
    @if ($showCharts)
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        new Chart(document.getElementById('barChart'), {
            type: 'bar',
            data: {
                labels: @json($categoryChart['labels']),
                datasets: [{
                    label: 'Jumlah Tiket',
                    data: @json($categoryChart['data']),
                    backgroundColor: '#3b82f6'
                }]
            },
            options: {
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    }
                }
            }
        });

        new Chart(document.getElementById('lineChart'), {
            type: 'line',
            data: {
                labels: @json($trendChart['labels']),
                datasets: [{
                    label: 'Tiket Masuk',
                    data: @json($trendChart['data']),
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
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    }
                }
            }
        });
    </script>
    @endif
@endpush
