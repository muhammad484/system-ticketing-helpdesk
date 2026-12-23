@extends('layouts.app')

@section('title', 'Detail Tiket - Tolong Aku')

@section('content')
    <!-- Breadcrumb -->
    <div class="text-sm text-gray-600 mb-4">
        <a href="{{ url('/tickets') }}" class="hover:underline">Tiket</a>
        <span class="mx-1">&rarr;</span>
        <span class="font-medium text-gray-800">Detail Tiket #TKT-20250219-0004</span>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <!-- Kolom Kiri (Detail Kendala + Diskusi) -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Card Detail Kendala -->
            <div class="bg-gray-300/80 rounded-2xl p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-4 border-b border-gray-800">
                    <h2 class="font-bold text-gray-900">Detail Kendala</h2>
                    <div class="flex items-center gap-2">
                        <span class="bg-blue-500 text-white text-xs px-3 py-1 rounded-full">
                            Kategori: hardware
                        </span>
                        <span class="bg-red-600 text-white text-xs px-3 py-1 rounded-full">
                            Prioritas: Urgent
                        </span>
                    </div>
                </div>

                <div class="mb-4">
                    <h3 class="font-semibold text-sm mb-1">Deskripsi</h3>
                    <p class="text-sm text-gray-800 leading-relaxed">
                        Komputer tidak bisa menyala setelah terjadi pemadaman listrik mendadak di ruang lab. Sudah dicoba
                        mengganti kabel power namun lampu indikator tetap mati.
                    </p>
                </div>

                <div>
                    <h3 class="font-semibold text-sm mb-2">Lampiran</h3>
                    <img src="https://via.placeholder.com/120" alt="Lampiran Kerusakan"
                        class="w-28 h-28 object-cover rounded-lg border border-gray-400">
                </div>
            </div>

            <!-- Card Diskusi -->
            <div class="bg-gray-300/80 rounded-2xl p-6">
                <h2 class="font-bold text-gray-900 pb-3 mb-4 border-b border-gray-800">Diskusi (3)</h2>

                <div class="space-y-4 mb-5">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-full bg-black text-white flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-user text-xs"></i>
                        </div>
                        <div class="text-sm">
                            <p><span class="font-bold">Andi Purnama</span> (User) <span class="text-xs text-gray-600">3 Jam
                                    yang lalu</span></p>
                            <p class="text-gray-800">Mohon segera dicek ya mas, PC ini dipakai untuk input data.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-full bg-black text-white flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-user text-xs"></i>
                        </div>
                        <div class="text-sm">
                            <p><span class="font-bold">Budi Santoso</span> (Teknisi) <span class="text-xs text-gray-600">30
                                    Menit yang lalu</span></p>
                            <p class="text-gray-800">Siap pak, saya sedang menuju lokasi untuk pengecekan power supply.</p>
                        </div>
                    </div>
                </div>

                <!-- Input Komentar -->
                <form action="#" method="POST" class="relative">
                    @csrf
                    <input type="text" name="comment" placeholder="Tulis pesan diskusi..."
                        class="w-full bg-white rounded-full py-2.5 pl-4 pr-12 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <button type="submit"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-black hover:text-blue-600 transition">
                        <i class="fa-solid fa-paper-plane"></i>
                    </button>
                </form>
            </div>
        </div>

        <!-- Kolom Kanan (Panel Kontrol Status) -->
        <div class="bg-gray-300/80 rounded-2xl p-6">
            <h2 class="text-center font-bold text-gray-900 pb-3 mb-4 border-b border-gray-800">
                Panel Kontrol Status
            </h2>

            <!-- Status Tiket -->
            <div class="mb-5">
                <label class="block font-bold text-sm mb-2">Status Tiket</label>
                <form action="#" method="POST" class="flex items-center gap-2">
                    @csrf
                    @method('PATCH')
                    <select name="status"
                        class="flex-1 bg-white border border-gray-400 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="open">Open</option>
                        <option value="in_progress" selected>In Progress</option>
                        <option value="pending">Pending</option>
                        <option value="finish">Finish</option>
                    </select>
                    <button type="submit"
                        class="bg-blue-600 text-white text-sm font-medium px-4 py-1.5 rounded-lg hover:bg-blue-700 transition">
                        Update
                    </button>
                </form>
            </div>

            <!-- Teknisi -->
            <div class="mb-5">
                <h3 class="font-bold text-sm mb-2">Teknisi</h3>
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-black text-white flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-user text-xs"></i>
                    </div>
                    <div class="text-xs">
                        <p class="font-bold text-gray-900">Budi Santoso</p>
                        <p class="text-gray-700">Teknisi Jaringan (IT Support)</p>
                    </div>
                </div>
            </div>

            <!-- SLA & Durasi -->
            <div class="mb-5">
                <h3 class="font-bold text-sm mb-2">SLA & Durasi</h3>
                <div class="flex justify-between text-xs mb-1">
                    <span>02j : 13m : 30d tersisa</span>
                    <span>70%</span>
                </div>
                <div class="w-full bg-white h-3 rounded-full overflow-hidden">
                    <div class="bg-indigo-400 h-full rounded-full" style="width: 70%"></div>
                </div>
                <p class="text-xs text-gray-700 mt-1">Target selesai: hari ini, 13:59 WIB</p>
            </div>

            <!-- Riwayat Aktivitas -->
            <div>
                <h3 class="font-bold text-sm mb-3">Riwayat Aktivitas</h3>
                <ol class="relative border-l border-red-500 ml-12 space-y-3 text-xs">
                    <li class="pl-4 relative">
                        <span class="absolute -left-[48px] text-gray-700">09:56</span>
                        <span class="absolute -left-[5px] top-1 w-2 h-2 rounded-full bg-red-600"></span>
                        Tiket dibuat oleh Andi Purnama
                    </li>
                    <li class="pl-4 relative">
                        <span class="absolute -left-[48px] text-gray-700">10:31</span>
                        <span class="absolute -left-[5px] top-1 w-2 h-2 rounded-full bg-red-600"></span>
                        Status diubah ke Terbuka
                    </li>
                    <li class="pl-4 relative">
                        <span class="absolute -left-[48px] text-gray-700">12:31</span>
                        <span class="absolute -left-[5px] top-1 w-2 h-2 rounded-full bg-red-600"></span>
                        Ditugaskan ke Budi Santoso
                    </li>
                    <li class="pl-4 relative">
                        <span class="absolute -left-[48px] text-gray-700">12:45</span>
                        <span class="absolute -left-[5px] top-1 w-2 h-2 rounded-full bg-red-600"></span>
                        Status diubah In Progress
                    </li>
                </ol>
            </div>
        </div>
    </div>
@endsection
