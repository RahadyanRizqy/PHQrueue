<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin — PHQrueue</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-900 text-slate-900 antialiased flex items-center justify-center px-4">
    <div class="max-w-md w-full bg-white rounded-2xl shadow-xl p-6 sm:p-8 border border-slate-200">
        <div class="mb-6">
            <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-md bg-slate-900 text-white text-xs font-semibold mb-3">
                Pelita Hati School &bull; Admin Full Authority
            </div>
            <h1 class="text-2xl font-bold text-slate-900">Login Dasbor Admin</h1>
            <p class="text-sm text-slate-600 mt-1">
                Masuk untuk mengelola wali murid, 14 kelas &amp; QR Code, serta antrean report card distrubution day.
            </p>
        </div>

        @if ($errors->any())
            <div class="mb-5 p-3.5 rounded-xl bg-red-50 border border-red-200 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.attempt') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-sm font-semibold text-slate-700 mb-1">Email Admin</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    placeholder="Masukkan email admin"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none"
                >
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-slate-700 mb-1">Password</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    placeholder="••••••••"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none"
                >
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
                <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-blue-600">
                <span>Ingat sesi admin</span>
            </label>

            <button
                type="submit"
                class="w-full py-3 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-sm shadow-sm cursor-pointer transition"
            >
                Masuk Dasbor Admin
            </button>
        </form>

        <div class="mt-5 pt-4 border-t border-slate-100 text-center">
            <a href="{{ route('home') }}" class="text-xs font-medium text-slate-500 hover:text-blue-600">
                &larr; Kembali ke Portal Wali Murid
            </a>
        </div>
    </div>
</body>
</html>
