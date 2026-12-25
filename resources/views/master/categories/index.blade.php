@extends('layouts.app')

@section('title', 'Master Kategori - Tolong Aku')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Master Kategori</h1>
            <p class="text-sm text-gray-600">Kelola kategori jenis kendala pada laporan tiket.</p>
        </div>
        <button type="button" onclick="openModal()"
            class="inline-flex items-center gap-2 bg-blue-600 text-white text-sm font-semibold px-4 py-2.5 rounded-xl hover:bg-blue-700 transition">
            <i class="fa-solid fa-plus"></i>
            <span>Tambah Kategori</span>
        </button>
    </div>

    <div class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm overflow-x-auto">
        <table id="masterTable" class="w-full text-sm text-left text-gray-700">
            <thead class="text-xs text-gray-700 uppercase bg-gray-100">
                <tr>
                    <th class="px-4 py-3 rounded-tl-lg w-16">No</th>
                    <th class="px-4 py-3">Nama Kategori</th>
                    <th class="px-4 py-3">Deskripsi</th>
                    <th class="px-4 py-3">Jumlah Tiket</th>
                    <th class="px-4 py-3 rounded-tr-lg text-center w-32">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($records as $record)
                    <tr class="border-b border-gray-100 hover:bg-gray-50">
                        <td class="px-4 py-3">{{ $loop->iteration }}</td>
                        <td class="px-4 py-3 font-medium text-gray-900">{{ $record->categories }}</td>
                        <td class="px-4 py-3">{{ $record->description ?: '-' }}</td>
                        <td class="px-4 py-3">{{ $record->tickets_count }}</td>
                        <td class="px-4 py-3 text-center space-x-1 whitespace-nowrap">
                            @include('master._actions', [
                                'updateUrl' => route('master.categories.update', $record),
                                'destroyUrl' => route('master.categories.destroy', $record),
                                'fields' => ['name' => $record->categories, 'description' => $record->description],
                                'label' => $record->categories,
                            ])
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Modal Tambah/Edit Kategori -->
    <div id="formModal" class="fixed inset-0 z-50 hidden bg-black/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl w-full max-w-md p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-200">
                <h3 id="modalTitle" class="text-lg font-bold text-gray-900">Form Kategori</h3>
                <button type="button" onclick="closeModal()" class="text-gray-500 hover:text-gray-800"><i
                        class="fa-solid fa-xmark"></i></button>
            </div>
            <form id="masterForm" action="{{ route('master.categories.store') }}" method="POST" class="space-y-4"
                data-store-url="{{ route('master.categories.store') }}" data-title="Kategori">
                @csrf
                <input type="hidden" name="_method" value="PUT" id="formMethod" disabled>
                <div>
                    <label class="block text-xs font-semibold mb-1">Nama Kategori</label>
                    <input type="text" name="name" required maxlength="100" placeholder="Contoh: Hardware"
                        class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Deskripsi</label>
                    <textarea name="description" rows="3" maxlength="1000" placeholder="Penjelasan singkat kategori..."
                        class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"></textarea>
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
