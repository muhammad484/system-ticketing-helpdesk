<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Tolong Aku</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="bg-gray-50 min-h-screen flex flex-col items-center justify-center p-4">

    <h1 class="text-3xl font-extrabold text-black mb-6">Silahkan Login Dulu..!</h1>

    <div class="w-full max-w-md bg-gray-300/80 rounded-3xl p-8 shadow-sm">
        <h2 class="text-2xl font-medium text-center text-gray-900 mb-6">Form Login</h2>

        @if (session('status'))
            <div class="mb-4 rounded-xl border border-green-300 bg-green-100 px-4 py-3 text-sm text-green-800" role="status">
                <i class="fa-solid fa-circle-check mr-1"></i> {{ session('status') }}
            </div>
        @endif

        <form action="{{ route('login.store') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-sm font-bold text-gray-900 mb-1">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                    class="w-full bg-white rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                @error('email')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-bold text-gray-900 mb-1">Password</label>
                <div class="relative">
                    <input type="password" id="password" name="password" required
                        class="w-full bg-white rounded-xl px-4 py-2.5 pr-10 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <button type="button" onclick="togglePassword()"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-black hover:text-gray-600">
                        <i id="eyeIcon" class="fa-solid fa-eye"></i>
                    </button>
                </div>
                <a href="{{ route('password.request') }}" class="inline-block text-xs text-gray-700 hover:underline mt-1">Lupa password?</a>
            </div>

            <div class="pt-3 text-center">
                <button type="submit"
                    class="w-48 bg-blue-600 text-white font-bold py-2.5 rounded-xl hover:bg-blue-700 transition tracking-wide">
                    SUBMIT
                </button>
            </div>
        </form>

        @if ($demoEnabled ?? false)
            <div class="mt-6 pt-5 border-t border-gray-400/60">
                <p class="text-center text-sm font-bold text-gray-900 mb-3">Coba cepat (akun demo)</p>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (['admin' => 'Admin', 'it_support' => 'IT Support', 'user' => 'User'] as $key => $label)
                        <form action="{{ route('login.demo', $key) }}" method="POST">
                            @csrf
                            <button type="submit"
                                class="w-full bg-white text-gray-900 text-sm font-semibold py-2 rounded-xl hover:bg-gray-100 transition">
                                {{ $label }}
                            </button>
                        </form>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            const icon = document.getElementById('eyeIcon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }
    </script>
</body>

</html>
