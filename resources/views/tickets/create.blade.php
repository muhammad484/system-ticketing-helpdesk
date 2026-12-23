@extends('layouts.app')

@section('title', 'Buat Ticket Baru - Tolong Aku')

@section('content')
    <!-- Breadcrumb -->
    <div class="text-sm text-gray-600 mb-4">
        <a href="{{ route('tickets.create') }}" class="hover:underline">Ticket</a>
        <span class="mx-1">&rarr;</span>
        <span class="font-medium text-gray-800">Buat Ticket Baru</span>
    </div>

    <div class="max-w-3xl">
        <!-- Header Form -->
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Buat Ticket Baru</h1>
            <p class="text-sm text-gray-600">Silakan isi detail kendala yang Anda alami agar tim IT dapat segera
                menanganinya.</p>
        </div>

        <!-- Card Form -->
        <div class="bg-white border border-gray-200 rounded-2xl p-6 shadow-sm">
            <form action="{{ route('tickets.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf

                <!-- Judul Kendala -->
                <div>
                    <label for="title" class="block text-sm font-semibold text-gray-800 mb-1.5">
                        Judul Kendala <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="title" name="title" value="{{ old('title') }}" required
                        placeholder="Contoh: PC Lab 2 tidak bisa menyala"
                        class="w-full bg-gray-50 border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 @error('title') border-red-500 @enderror">
                    @error('title')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Grid Kategori & Prioritas -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Kategori -->
                    <div>
                        <label for="category_id" class="block text-sm font-semibold text-gray-800 mb-1.5">
                            Kategori <span class="text-red-500">*</span>
                        </label>
                        <select id="category_id" name="category_id" required
                            class="w-full bg-gray-50 border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 @error('category_id') border-red-500 @enderror">
                            <option value="" disabled selected>Pilih Kategori</option>
                            @foreach ($categories ?? [] as $category)
                                <option value="{{ $category->id }}"
                                    {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                    {{ $category->name }}
                                </option>
                            @endforeach

                            {{-- Data sementara jika belum terhubung ke database --}}
                            @if (empty($categories))
                                <option value="1">Hardware</option>
                                <option value="2">Software</option>
                                <option value="3">Network</option>
                                <option value="4">Lainnya</option>
                            @endif
                        </select>
                        @error('category_id')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Prioritas -->
                    <div>
                        <label for="priority_id" class="block text-sm font-semibold text-gray-800 mb-1.5">
                            Prioritas <span class="text-red-500">*</span>
                        </label>
                        <select id="priority_id" name="priority_id" required
                            class="w-full bg-gray-50 border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 @error('priority_id') border-red-500 @enderror">
                            <option value="" disabled selected>Pilih Prioritas</option>
                            @foreach ($priorities ?? [] as $priority)
                                <option value="{{ $priority->id }}"
                                    {{ old('priority_id') == $priority->id ? 'selected' : '' }}>
                                    {{ $priority->name }}
                                </option>
                            @endforeach

                            {{-- Data sementara jika belum terhubung ke database --}}
                            @if (empty($priorities))
                                <option value="1">Low</option>
                                <option value="2">Medium</option>
                                <option value="3">High</option>
                                <option value="4">Urgent</option>
                            @endif
                        </select>
                        @error('priority_id')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Deskripsi -->
                <div>
                    <label for="description" class="block text-sm font-semibold text-gray-800 mb-1.5">
                        Deskripsi Kendala <span class="text-red-500">*</span>
                    </label>
                    <textarea id="description" name="description" rows="4" required
                        placeholder="Jelaskan kronologi atau detail masalah secara singkat..."
                        class="w-full bg-gray-50 border border-gray-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 @error('description') border-red-500 @enderror">{{ old('description') }}</textarea>
                    @error('description')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Lampiran Foto / Bukti -->
                <div>
                    <label for="attachment" class="block text-sm font-semibold text-gray-800 mb-1.5">
                        Lampiran Foto / Screenshot <span class="text-xs font-normal text-gray-500">(Opsional, maks.
                            2MB)</span>
                    </label>
                    <input type="file" id="attachment" name="attachment" accept="image/*" onchange="previewImage(event)"
                        class="w-full text-sm text-gray-600 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 border border-gray-300 rounded-xl bg-gray-50 cursor-pointer">
                    @error('attachment')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror

                    <!-- Preview Gambar -->
                    <div id="imagePreviewWrapper" class="hidden mt-3">
                        <img id="imagePreview" src="#" alt="Preview Lampiran"
                            class="w-40 h-40 object-cover rounded-xl border border-gray-300">
                    </div>
                </div>

                <!-- Tombol Aksi -->
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                    <a href="{{ route('tickets.index') }}"
                        class="px-5 py-2.5 bg-gray-200 text-gray-800 text-sm font-medium rounded-xl hover:bg-gray-300 transition">
                        Batal
                    </a>
                    <button type="submit"
                        class="inline-flex items-center gap-2 px-6 py-2.5 bg-blue-600 text-white text-sm font-semibold rounded-xl hover:bg-blue-700 transition">
                        <i class="fa-solid fa-paper-plane"></i>
                        <span>Kirim Ticket</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function previewImage(event) {
            const input = event.target;
            const wrapper = document.getElementById('imagePreviewWrapper');
            const preview = document.getElementById('imagePreview');

            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    wrapper.classList.remove('hidden');
                };
                reader.readAsDataURL(input.files[0]);
            } else {
                wrapper.classList.add('hidden');
            }
        }
    </script>
@endpush
