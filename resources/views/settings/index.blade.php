@extends('layouts.app')

@section('title', 'Pengaturan Akun - Tolong Aku')

@section('content')
    <!-- Header Halaman -->
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Setting</h1>
        <p class="text-sm text-gray-600">Kelola informasi profil, keamanan kata sandi, dan preferensi akun Anda.</p>
    </div>

    <!-- Alert Sukses (jika ada session success) -->
    @if (session('success'))
        <div
            class="mb-5 px-4 py-3 rounded-xl bg-green-100 border border-green-300 text-green-800 text-sm flex items-center justify-between">
            <span><i class="fa-solid fa-circle-check mr-2"></i>{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-green-700 hover:text-green-900">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <!-- Kolom Kiri: Kartu Ringkasan Profil -->
        <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm text-center">
            <div
                class="w-24 h-24 rounded-full bg-blue-600 text-white flex items-center justify-center text-3xl font-bold mx-auto mb-4">
                <i class="fa-solid fa-user"></i>
            </div>
            <h2 class="text-lg font-bold text-gray-900">{{ auth()->user()->name ?? 'Andi Purnama' }}</h2>
            <p class="text-sm text-gray-500">{{ auth()->user()->email ?? 'andi@company.com' }}</p>

            <div class="mt-4 flex justify-center gap-2">
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-700">
                    {{ auth()->user()->role->name ?? 'IT Support' }}
                </span>
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                    {{ auth()->user()->department->name ?? 'Departemen IT' }}
                </span>
            </div>

            <div class="mt-6 pt-5 border-t border-gray-100 text-left text-xs text-gray-600 space-y-2">
                <div class="flex justify-between">
                    <span>Status Akun</span>
                    <span class="font-semibold text-green-600">Aktif</span>
                </div>
                <div class="flex justify-between">
                    <span>Terakhir Login</span>
                    <span class="font-medium text-gray-800">{{ date('d M Y, H:i') }}</span>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Tab Pengaturan -->
        <div class="lg:col-span-2 bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">
            <!-- Navigasi Tab -->
            <div class="flex border-b border-gray-200 bg-gray-50 px-6 pt-3 gap-6">
                <button type="button" onclick="switchTab('profile')" id="tab-profile"
                    class="pb-3 text-sm font-semibold border-b-2 border-blue-600 text-blue-600 transition">
                    <i class="fa-regular fa-id-badge mr-1.5"></i> Profil
                </button>
                <button type="button" onclick="switchTab('password')" id="tab-password"
                    class="pb-3 text-sm font-medium border-b-2 border-transparent text-gray-500 hover:text-gray-800 transition">
                    <i class="fa-solid fa-lock mr-1.5"></i> Ubah Password
                </button>
            </div>

            <!-- Isi Tab 1: Edit Profil -->
            <div id="content-profile" class="p-6">
                <form action="{{ route('settings.profile') }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="name" class="block text-sm font-semibold text-gray-800 mb-1">Nama Lengkap</label>
                        <input type="text" id="name" name="name"
                            value="{{ old('name', auth()->user()->name ?? 'Andi Purnama') }}" required
                            class="w-full bg-gray-50 border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-semibold text-gray-800 mb-1">Email /
                            Username</label>
                        <input type="email" id="email" name="email"
                            value="{{ old('email', auth()->user()->email ?? 'andi@company.com') }}" required
                            class="w-full bg-gray-50 border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-gray-800 mb-1">Role</label>
                            <input type="text" value="{{ auth()->user()->role->name ?? 'IT Support' }}" disabled
                                class="w-full bg-gray-200/70 border border-gray-300 rounded-xl px-4 py-2.5 text-sm text-gray-600 cursor-not-allowed">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-800 mb-1">Departemen</label>
                            <input type="text" value="{{ auth()->user()->department->name ?? 'Departemen IT' }}"
                                disabled
                                class="w-full bg-gray-200/70 border border-gray-300 rounded-xl px-4 py-2.5 text-sm text-gray-600 cursor-not-allowed">
                        </div>
                    </div>

                    <div class="pt-4 flex justify-end border-t border-gray-100">
                        <button type="submit"
                            class="inline-flex items-center gap-2 bg-blue-600 text-white text-sm font-semibold px-6 py-2.5 rounded-xl hover:bg-blue-700 transition">
                            <i class="fa-solid fa-floppy-disk"></i>
                            <span>Simpan Perubahan</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Isi Tab 2: Ubah Password -->
            <div id="content-password" class="p-6 hidden">
                <form action="{{ route('settings.password') }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="current_password" class="block text-sm font-semibold text-gray-800 mb-1">Password Saat
                            Ini</label>
                        <input type="password" id="current_password" name="current_password" required
                            class="w-full bg-gray-50 border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label for="new_password" class="block text-sm font-semibold text-gray-800 mb-1">Password
                            Baru</label>
                        <input type="password" id="new_password" name="new_password" required minlength="8"
                            placeholder="Minimal 8 karakter"
                            class="w-full bg-gray-50 border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label for="new_password_confirmation"
                            class="block text-sm font-semibold text-gray-800 mb-1">Konfirmasi Password Baru</label>
                        <input type="password" id="new_password_confirmation" name="new_password_confirmation" required
                            minlength="8" placeholder="Ulangi password baru"
                            class="w-full bg-gray-50 border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div class="pt-4 flex justify-end border-t border-gray-100">
                        <button type="submit"
                            class="inline-flex items-center gap-2 bg-blue-600 text-white text-sm font-semibold px-6 py-2.5 rounded-xl hover:bg-blue-700 transition">
                            <i class="fa-solid fa-key"></i>
                            <span>Perbarui Password</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function switchTab(tab) {
            const isProfile = tab === 'profile';

            // Toggle konten
            document.getElementById('content-profile').classList.toggle('hidden', !isProfile);
            document.getElementById('content-password').classList.toggle('hidden', isProfile);

            // Toggle style tombol tab
            const btnProfile = document.getElementById('tab-profile');
            const btnPassword = document.getElementById('tab-password');

            if (isProfile) {
                btnProfile.className = 'pb-3 text-sm font-semibold border-b-2 border-blue-600 text-blue-600 transition';
                btnPassword.className =
                    'pb-3 text-sm font-medium border-b-2 border-transparent text-gray-500 hover:text-gray-800 transition';
            } else {
                btnPassword.className = 'pb-3 text-sm font-semibold border-b-2 border-blue-600 text-blue-600 transition';
                btnProfile.className =
                    'pb-3 text-sm font-medium border-b-2 border-transparent text-gray-500 hover:text-gray-800 transition';
            }
        }
    </script>
@endpush
