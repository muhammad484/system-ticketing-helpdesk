<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - Tolong Aku</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="bg-gray-50 min-h-screen flex flex-col items-center justify-center p-4">

    <h1 class="text-3xl font-extrabold text-black mb-6">Lupa Password?</h1>

    <div class="w-full max-w-md bg-gray-300/80 rounded-3xl p-8 shadow-sm">
        <p class="text-sm text-gray-800 mb-5 text-center">
            Masukkan email akun Anda. Kami akan mengirim tautan untuk mengatur ulang password.
        </p>

        @if (session('status'))
            <div class="mb-4 rounded-xl border border-green-300 bg-green-100 px-4 py-3 text-sm text-green-800" role="status">
                <i class="fa-solid fa-circle-check mr-1"></i> {{ session('status') }}
            </div>
        @endif

        <form action="{{ route('password.email') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-sm font-bold text-gray-900 mb-1">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus maxlength="100"
                    class="w-full bg-white rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                @error('email')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-3 text-center">
                <button type="submit"
                    class="w-56 bg-blue-600 text-white font-bold py-2.5 rounded-xl hover:bg-blue-700 transition tracking-wide">
                    KIRIM TAUTAN RESET
                </button>
            </div>
        </form>

        <p class="text-center mt-5">
            <a href="{{ route('login') }}" class="text-sm text-gray-800 hover:underline">
                <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke login
            </a>
        </p>
    </div>
</body>

</html>
