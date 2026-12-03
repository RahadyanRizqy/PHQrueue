@extends('layouts.app')

@section('title', 'Login Wali Murid — PHQrueue')

@section('content')
<div class="max-w-md mx-auto">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
        <div class="mb-6">
            <span class="inline-block px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-700 text-xs font-semibold mb-2">
                Pelita Hati School &bull; Report Card Distribution Day
            </span>
            <h1 class="text-2xl font-bold text-slate-900">Login Wali Murid</h1>
            <p class="text-sm text-slate-600 mt-1">
                Masuk menggunakan email dan password yang telah didaftarkan.
            </p>
        </div>

        @if ($errors->any())
            <div class="mb-5 p-4 rounded-xl bg-red-50 border border-red-200 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('parent.login.attempt') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-sm font-semibold text-slate-700 mb-1">
                    Email
                </label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email', $prefillEmail ?? '') }}"
                    required
                    autofocus
                    placeholder="Contoh: roysuryo@gmail.com"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none"
                >
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-slate-700 mb-1">
                    Password
                </label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    placeholder="Masukkan password Anda"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none"
                >
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
                <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                <span>Ingat saya di perangkat ini</span>
            </label>

            <button
                type="submit"
                class="w-full py-3 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm shadow-sm cursor-pointer transition"
            >
                Masuk
            </button>
        </form>

        <div class="mt-5 pt-5 border-t border-slate-100 text-center text-sm text-slate-600">
            Belum punya akun?
            <a href="{{ route('parent.register') }}" class="font-semibold text-blue-600 hover:underline">
                Daftar Wali Murid
            </a>
        </div>
    </div>
</div>
@endsection
