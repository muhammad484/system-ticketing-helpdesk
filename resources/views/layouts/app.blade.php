<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Tolong Aku - Helpdesk')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Font Awesome untuk ikon (opsional, bisa diganti SVG/Heroicons) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="bg-gray-50 text-gray-800 font-sans antialiased overflow-hidden">

    <!-- Kunci tinggi layar tepat 100vh -->
    <div class="h-screen flex flex-col">
        <!-- Header (otomatis tetap di atas) -->
        @include('layouts.header')

        <!-- Wrapper Sidebar + Main Content -->
        <div class="flex flex-1 overflow-hidden">
            <!-- Sidebar (otomatis tetap di kiri) -->
            @include('layouts.sidebar')

            <!-- Hanya area ini yang bisa di-scroll -->
            <main class="flex-1 p-6 overflow-y-auto">
                <!-- Alert (FR-13): flash sukses/gagal & ringkasan error validasi -->
                @if (session('success'))
                    <div class="mb-4 flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800"
                        role="status">
                        <i class="fa-solid fa-circle-check mt-0.5"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif
                @if (session('error'))
                    <div class="mb-4 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
                        role="alert">
                        <i class="fa-solid fa-circle-exclamation mt-0.5"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif
                @if ($errors->any())
                    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                        <p class="font-semibold mb-1"><i class="fa-solid fa-circle-exclamation mr-1"></i> Periksa kembali isian Anda:</p>
                        <ul class="list-disc pl-5 space-y-0.5">
                            @foreach ($errors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')

                <!-- Footer -->
                @include('layouts.footer')
            </main>
        </div>
    </div>

    <!-- Modal Konfirmasi Logout -->
    <div id="logoutModal" class="fixed inset-0 z-50 hidden bg-black/50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl w-full max-w-sm p-6 shadow-xl text-center">
            <!-- Ikon Peringatan -->
            <div
                class="w-14 h-14 rounded-full bg-red-100 text-red-600 flex items-center justify-center mx-auto mb-4 text-2xl">
                <i class="fa-solid fa-right-from-bracket"></i>
            </div>

            <h3 class="text-lg font-bold text-gray-900 mb-1">Konfirmasi Logout</h3>
            <p class="text-sm text-gray-600 mb-6">Apakah Anda yakin ingin keluar dari aplikasi Tolong Aku?</p>

            <div class="flex items-center justify-center gap-3">
                <button type="button" onclick="closeLogoutModal()"
                    class="flex-1 px-4 py-2.5 bg-gray-200 text-gray-800 text-sm font-semibold rounded-xl hover:bg-gray-300 transition">
                    Batal
                </button>
                <form action="{{ route('logout') }}" method="POST" class="flex-1">
                    @csrf
                    <button type="submit"
                        class="w-full px-4 py-2.5 bg-red-600 text-white text-sm font-semibold rounded-xl hover:bg-red-700 transition">
                        Ya, Logout
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function openLogoutModal() {
            document.getElementById('logoutModal').classList.remove('hidden');
        }

        function closeLogoutModal() {
            document.getElementById('logoutModal').classList.add('hidden');
        }
    </script>

    @stack('scripts')
</body>

</html>
