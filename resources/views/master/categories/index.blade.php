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
                    <th class="px-4 py-3 rounded-tr-lg text-center w-32">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $categories = $categories ?? [
                        [
                            'id' => 1,
                            'name' => 'Hardware',
                            'description' => 'Kerusakan perangkat keras seperti PC, laptop, printer, monitor.',
                        ],
                        [
                            'id' => 2,
                            'name' => 'Software',
                            'description' => 'Kendala aplikasi, sistem operasi, instalasi, atau error software.',
                        ],
                        [
                            'id' => 3,
                            'name' => 'Network',
                            'description' => 'Masalah jaringan LAN, WiFi, internet, atau akses server.',
                        ],
                        ['id' => 4, 'name' => 'Lainnya', 'description' => 'Kendala IT lain di luar kategori utama.'],
                    ];
                @endphp
                @foreach ($categories as $index => $category)
                    <tr class="border-b border-gray-100 hover:bg-gray-50">
                        <td class="px-4 py-3">{{ $index + 1 }}</td>
                        <td class="px-4 py-3 font-medium text-gray-900">{{ $category['name'] }}</td>
                        <td class="px-4 py-3">{{ $category['description'] }}</td>
                        <td class="px-4 py-3 text-center space-x-1">
                            <button type="button" onclick="openModal()"
                                class="px-2.5 py-1 bg-amber-500 text-white rounded-lg text-xs hover:bg-amber-600"><i
                                    class="fa-solid fa-pen"></i></button>
                            <button type="button"
                                class="px-2.5 py-1 bg-red-600 text-white rounded-lg text-xs hover:bg-red-700"><i
                                    class="fa-solid fa-trash"></i></button>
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
                <h3 class="text-lg font-bold text-gray-900">Form Kategori</h3>
                <button type="button" onclick="closeModal()" class="text-gray-500 hover:text-gray-800"><i
                        class="fa-solid fa-xmark"></i></button>
            </div>
            <form action="#" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold mb-1">Nama Kategori</label>
                    <input type="text" name="name" required placeholder="Contoh: Hardware"
                        class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Deskripsi</label>
                    <textarea name="description" rows="3" placeholder="Penjelasan singkat kategori..."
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
    <link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.min.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#masterTable').DataTable();
        });

        function openModal() {
            document.getElementById('formModal').classList.remove('hidden');
        }

        function closeModal() {
            document.getElementById('formModal').classList.add('hidden');
        }
    </script>
@endpush
