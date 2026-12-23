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

        <form action="{{ url('/login') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label for="username" class="block text-sm font-bold text-gray-900 mb-1">Username</label>
                <input type="text" id="username" name="username" required
                    class="w-full bg-white rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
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
                <a href="#" class="inline-block text-xs text-gray-700 hover:underline mt-1">Forgot password?</a>
            </div>

            <div class="pt-3 text-center">
                <button type="submit"
                    class="w-48 bg-blue-600 text-white font-bold py-2.5 rounded-xl hover:bg-blue-700 transition tracking-wide">
                    SUBMIT
                </button>
            </div>
        </form>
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
