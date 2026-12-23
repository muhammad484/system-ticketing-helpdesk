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
                @yield('content')

                <!-- Footer -->
                @include('layouts.footer')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>

</html>
