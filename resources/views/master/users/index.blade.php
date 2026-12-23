@extends('layouts.app')

@section('title', 'Master User - Tolong Aku')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Master User</h1>
            <p class="text-sm text-gray-600">Kelola data akun pengguna, role, dan departemen.</p>
        </div>
        <button type="button" onclick="openModal()"
            class="inline-flex items-center gap-2 bg-blue-600 text-white text-sm font-semibold px-4 py-2.5 rounded-xl hover:bg-blue-700 transition">
            <i class="fa-solid fa-plus"></i>
            <span>Tambah User</span>
        </button>
    </div>

    <div class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm overflow-x-auto">
        <table id="masterTable" class="w-full text-sm text-left text-gray-700">
            <thead class="text-xs text-gray-700 uppercase bg-gray-100">
                <tr>
                    <th class="px-4 py-3 rounded-tl-lg">No</th>
                    <th class="px-4 py-3">Nama</th>
                    <th class="px-4 py-3">Email / Username</th>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3">Departemen</th>
                    <th class="px-4 py-3 rounded-tr-lg text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $users = $users ?? [
                        [
                            'id' => 1,
                            'name' => 'Andi Purnama',
                            'email' => 'andi@company.com',
                            'role' => 'User',
                            'department' => 'Keuangan',
                        ],
                        [
                            'id' => 2,
                            'name' => 'Budi Santoso',
                            'email' => 'budi@company.com',
                            'role' => 'Teknisi',
                            'department' => 'IT Support',
                        ],
                        [
                            'id' => 3,
                            'name' => 'Admin Utama',
                            'email' => 'admin@company.com',
                            'role' => 'Admin',
                            'department' => 'IT Support',
                        ],
                    ];
                @endphp
                @foreach ($users as $index => $user)
                    <tr class="border-b border-gray-100 hover:bg-gray-50">
                        <td class="px-4 py-3">{{ $index + 1 }}</td>
                        <td class="px-4 py-3 font-medium text-gray-900">{{ $user['name'] }}</td>
                        <td class="px-4 py-3">{{ $user['email'] }}</td>
                        <td class="px-4 py-3"><span
                                class="px-2.5 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-700">{{ $user['role'] }}</span>
                        </td>
                        <td class="px-4 py-3">{{ $user['department'] }}</td>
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

    <!-- Modal Tambah/Edit User -->
    <div id="formModal" class="fixed inset-0 z-50 hidden bg-black/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl w-full max-w-md p-6 shadow-xl">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-200">
                <h3 class="text-lg font-bold text-gray-900">Form User</h3>
                <button type="button" onclick="closeModal()" class="text-gray-500 hover:text-gray-800"><i
                        class="fa-solid fa-xmark"></i></button>
            </div>
            <form action="#" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold mb-1">Nama Lengkap</label>
                    <input type="text" name="name" required
                        class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Email</label>
                    <input type="email" name="email" required
                        class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Role</label>
                        <select name="role_id"
                            class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 text-sm">
                            <option value="1">Admin</option>
                            <option value="2">Teknisi</option>
                            <option value="3">User</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Departemen</label>
                        <select name="department_id"
                            class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 text-sm">
                            <option value="1">IT Support</option>
                            <option value="2">Keuangan</option>
                            <option value="3">HRD</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Password</label>
                    <input type="password" name="password"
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
