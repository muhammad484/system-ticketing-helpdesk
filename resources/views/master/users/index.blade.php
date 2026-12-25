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
                    <th class="px-4 py-3 rounded-tl-lg w-16">No</th>
                    <th class="px-4 py-3">Nama</th>
                    <th class="px-4 py-3">Email</th>
                    <th class="px-4 py-3">Role</th>
                    <th class="px-4 py-3">Departemen</th>
                    <th class="px-4 py-3 rounded-tr-lg text-center w-32">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($records as $record)
                    <tr class="border-b border-gray-100 hover:bg-gray-50">
                        <td class="px-4 py-3">{{ $loop->iteration }}</td>
                        <td class="px-4 py-3 font-medium text-gray-900">{{ $record->name }}</td>
                        <td class="px-4 py-3">{{ $record->email }}</td>
                        <td class="px-4 py-3"><span
                                class="px-2.5 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-700">{{ $record->role->role }}</span>
                        </td>
                        <td class="px-4 py-3">{{ $record->department->department }}</td>
                        <td class="px-4 py-3 text-center space-x-1 whitespace-nowrap">
                            @include('master._actions', [
                                'updateUrl' => route('master.users.update', $record),
                                'destroyUrl' => route('master.users.destroy', $record),
                                'fields' => [
                                    'name' => $record->name,
                                    'email' => $record->email,
                                    'role_id' => $record->role_id,
                                    'department_id' => $record->department_id,
                                ],
                                'label' => $record->name,
                                // Akun yang sedang login tidak boleh dihapus/diubah rolenya dari sini.
                                'locked' => $record->is(auth()->user()),
                            ])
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
                <h3 id="modalTitle" class="text-lg font-bold text-gray-900">Form User</h3>
                <button type="button" onclick="closeModal()" class="text-gray-500 hover:text-gray-800"><i
                        class="fa-solid fa-xmark"></i></button>
            </div>
            <form id="masterForm" action="{{ route('master.users.store') }}" method="POST" class="space-y-4"
                data-store-url="{{ route('master.users.store') }}" data-title="User">
                @csrf
                <input type="hidden" name="_method" value="PUT" id="formMethod" disabled>
                <div>
                    <label class="block text-xs font-semibold mb-1">Nama Lengkap</label>
                    <input type="text" name="name" required maxlength="100"
                        class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Email</label>
                    <input type="email" name="email" required maxlength="100"
                        class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Role</label>
                        <select name="role_id" required
                            class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 text-sm">
                            @foreach ($roles as $role)
                                <option value="{{ $role->id_role }}">{{ $role->role }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Departemen</label>
                        <select name="department_id" required
                            class="w-full bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 text-sm">
                            @foreach ($departments as $department)
                                <option value="{{ $department->id_department }}">{{ $department->department }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Password
                        <span class="font-normal text-gray-500">(min. 8 karakter; kosongkan saat edit jika tidak diubah)</span>
                    </label>
                    <input type="password" name="password" minlength="8" autocomplete="new-password"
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
