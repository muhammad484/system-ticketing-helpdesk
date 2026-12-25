<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Atur Ulang Password - Tolong Aku</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="bg-gray-50 min-h-screen flex flex-col items-center justify-center p-4">

    <h1 class="text-3xl font-extrabold text-black mb-6">Atur Ulang Password</h1>

    <div class="w-full max-w-md bg-gray-300/80 rounded-3xl p-8 shadow-sm">
        <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="email" class="block text-sm font-bold text-gray-900 mb-1">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required maxlength="100"
                    class="w-full bg-white rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                @error('email')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
                @error('token')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-bold text-gray-900 mb-1">Password Baru</label>
                <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password"
                    placeholder="Minimal 8 karakter"
                    class="w-full bg-white rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                @error('password')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-bold text-gray-900 mb-1">Konfirmasi Password Baru</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8"
                    autocomplete="new-password"
                    class="w-full bg-white rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="pt-3 text-center">
                <button type="submit"
                    class="w-56 bg-blue-600 text-white font-bold py-2.5 rounded-xl hover:bg-blue-700 transition tracking-wide">
                    SIMPAN PASSWORD
                </button>
            </div>
        </form>

        <p class="text-center mt-5">
            <a href="{{ route('password.request') }}" class="text-sm text-gray-800 hover:underline">Minta tautan baru</a>
        </p>
    </div>
</body>

</html>
