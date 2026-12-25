@extends('layouts.app')

@section('title', 'Master Status - Tolong Aku')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Master Status</h1>
            <p class="text-sm text-gray-600">Kelola status progres penanganan tiket.</p>
        </div>
        <button type="button" onclick="openModal()"
            class="inline-flex items-center gap-2 bg-blue-600 text-white text-sm font-semibold px-4 py-2.5 rounded-xl hover:bg-blue-700 transition">
            <i class="fa-solid fa-plus"></i>
            <span>Tambah Status</span>
        </button>
    </div>

    @php
        // Warna badge status mengikuti konvensi UI; status kustom memakai warna biru.
        $badgeColors = [
            'Open' => 'bg-rose-100 text-rose-700',
            'In Progress' => 'bg-amber-100 text-amber-700',
            'Pending' => 'bg-gray-200 text-gray-700',
            'Resolved' => 'bg-green-100 text-green-700',
            'Closed' => 'bg-gray-800 text-white',
        ];
    @endphp

    <div class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm overflow-x-auto">
        <table id="masterTable" class="w-full text-sm text-left text-gray-700">
            <thead class="text-xs text-gray-700 uppercase bg-gray-100">
                <tr>
                    <th class="px-4 py-3 rounded-tl-lg w-16">No</th>
                    <th class="px-4 py-3">Nama Status</th>
                    <th class="px-4 py-3">Badge Preview</th>
                    <th class="px-4 py-3">Jumlah Tiket</th>
                    <th class="px-4 py-3 rounded-tr-lg text-center w-32">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($records as $record)
                    <tr class="border-b border-gray-100 hover:bg-gray-50">
                        <td class="px-4 py-3">{{ $loop->iteration }}</td>
                        <td class="px-4 py-3 font-medium text-gray-900">{{ $record->status }}</td>
                        <td class="px-4 py-3"><span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $badgeColors[$record->status] ?? 'bg-blue-100 text-blue-700' }}">{{ $record->status }}</span></td>
                        <td class="px-4 py-3">{{ $record->tickets_count }}</td>
                        <td class="px-4 py-3 text-center space-x-1 whitespace-nowrap">
                            @include('master._actions', [
                                'updateUrl' => route('master.statuses.update', $record),
                                'destroyUrl' => route('master.statuses.destroy', $record),
                                'fields' => ['name' => $record->status],
                                'label' => $record->status,
                                'locked' => $record->isProtected(),
                            ])
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Modal Tambah/Edit Status -->
    <div id="formModal" class="fixed inset-0 z-50 hidden bg-black/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl w-full max-w-md p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-200">
                <h3 id="modalTitle" class="text-lg font-bold text-gray-900">Form Status</h3>
                <button type="button" onclick="closeModal()" class="text-gray-500 hover:text-gray-800"><i
                        class="fa-solid fa-xmark"></i></button>
            </div>
            <form id="masterForm" action="{{ route('master.statuses.store') }}" method="POST" class="space-y-4"
                data-store-url="{{ route('master.statuses.store') }}" data-title="Status">
                @csrf
                <input type="hidden" name="_method" value="PUT" id="formMethod" disabled>
                <div>
                    <label class="block text-xs font-semibold mb-1">Nama Status</label>
                    <input type="text" name="name" required maxlength="100" placeholder="Contoh: Escalated"
                        class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t border-gray-100">
                    <button type="button" onclick="closeModal()"
                        class="px-4 py-2 bg-gray-200 text-gray-800 rounded-lg text-sm">Batal</button>
                    <button type="submit"
                        class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700">Simpan</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    @include('master._scripts')
@endpush
