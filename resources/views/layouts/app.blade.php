<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'PHQrueue — Antrean Pengambilan Rapor')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/pelitahati_logo_v4.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased flex flex-col">
    <header class="bg-white border-b border-slate-200">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <img
                    src="{{ asset('images/pelitahati_logo_v4.png') }}"
                    alt="Pelita Hati School"
                    class="w-10 h-10 rounded-full object-contain bg-white p-0.5 shadow-sm border border-slate-200"
                >
                <div>
                    <div class="font-bold text-slate-900 leading-tight">PHQrueue</div>
                    <div class="text-[11px] text-slate-500 leading-tight">Antrean Pengambilan Rapor</div>
                </div>
            </a>

            <nav class="flex items-center gap-2 sm:gap-3 text-sm">
                @auth('parent')
                    <span class="hidden sm:inline text-slate-600 font-medium">
                        {{ Auth::guard('parent')->user()->parent_name }}
                    </span>
                    <form method="POST" action="{{ route('parent.logout') }}">
                        @csrf
                        <button type="submit" class="px-3.5 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-100 font-medium cursor-pointer transition">
                            Keluar
                        </button>
                    </form>
                @else
                    @if ($registrationEnabled)
                        <a href="{{ route('parent.register') }}" class="px-3 py-1.5 rounded-lg text-slate-700 hover:bg-slate-100 font-medium transition">
                            Daftar
                        </a>
                    @endif
                    <a href="{{ route('parent.login') }}" class="px-3.5 py-1.5 rounded-lg bg-blue-600 text-white hover:bg-blue-700 font-medium transition">
                        Login
                    </a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="flex-1 w-full max-w-4xl mx-auto px-4 sm:px-6 py-8 sm:py-10">
        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white py-4">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 text-center text-xs text-slate-500">
            <span>&copy; {{ date('Y') }} PHQrueue — Pelita Hati School</span>
        </div>
    </footer>
</body>
</html>
