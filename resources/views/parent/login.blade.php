@extends('layouts.app')

@section('title', 'Login Wali Murid — PHQrueue')

@section('content')
    <section class="mx-auto max-w-md py-3 sm:py-8">
        <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl shadow-slate-200/70">
            <div class="bg-gradient-to-br from-blue-700 to-blue-500 px-6 py-7 text-white sm:px-8">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-blue-100 transition hover:text-white focus:outline-none focus:ring-2 focus:ring-white/70 focus:ring-offset-2 focus:ring-offset-blue-600">
                    <span aria-hidden="true">←</span> Kembali ke portal
                </a>
                <p class="mt-7 text-xs font-bold tracking-[0.16em] text-blue-100">PENGAMBILAN RAPOR</p>
                <h1 class="mt-2 text-3xl font-extrabold tracking-tight">Selamat datang kembali</h1>
                <p class="mt-2 text-sm leading-6 text-blue-100">Masuk dengan email dan password yang sudah didaftarkan.</p>
            </div>

            <div class="p-6 sm:p-8">
                @if (session('status'))
                    <div class="mb-6 flex gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm leading-5 text-amber-900" role="status">
                        <svg aria-hidden="true" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3h.008v.008H12v-.008ZM10.3 3.9 2.5 18a1.5 1.5 0 0 0 1.3 2.25h16.4A1.5 1.5 0 0 0 21.5 18L13.7 3.9a1.95 1.95 0 0 0-3.4 0Z" />
                        </svg>
                        <p>{{ session('status') }}</p>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-6 flex gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm leading-5 text-red-800" role="alert">
                        <svg aria-hidden="true" class="mt-0.5 h-5 w-5 shrink-0 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 4.5h.008v.008H12v-.008Z" />
                        </svg>
                        <p>{{ $errors->first() }}</p>
                    </div>
                @endif

                <form method="POST" action="{{ route('parent.login.attempt') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="email" class="mb-2 block text-sm font-bold text-slate-800">Email terdaftar</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email', $prefillEmail ?? '') }}"
                            required
                            autofocus
                            autocomplete="email"
                            inputmode="email"
                            placeholder="nama@email.com"
                            @class(['w-full rounded-xl border px-4 py-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:ring-4', 'border-red-300 bg-red-50 focus:border-red-500 focus:ring-red-100' => $errors->has('email'), 'border-slate-300 bg-white focus:border-blue-500 focus:ring-blue-100' => ! $errors->has('email')])
                        >
                    </div>

                    <div>
                        <div class="mb-2 flex items-center justify-between gap-3">
                            <label for="password" class="block text-sm font-bold text-slate-800">Password</label>
                        </div>
                        <div class="relative">
                            <input
                                id="password"
                                name="password"
                                type="password"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan password Anda"
                                @class(['w-full rounded-xl border px-4 py-3 pr-12 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:ring-4', 'border-red-300 bg-red-50 focus:border-red-500 focus:ring-red-100' => $errors->has('password'), 'border-slate-300 bg-white focus:border-blue-500 focus:ring-blue-100' => ! $errors->has('password')])
                            >
                            <button type="button" data-password-toggle aria-controls="password" aria-label="Tampilkan password" aria-pressed="false" class="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-r-xl text-slate-500 transition hover:text-blue-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-blue-500">
                                <svg data-password-icon="show" aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.375-6.75 9.75-6.75S21.75 12 21.75 12 18.375 18.75 12 18.75 2.25 12 2.25 12Z" />
                                    <circle cx="12" cy="12" r="2.25" />
                                </svg>
                                <svg data-password-icon="hide" aria-hidden="true" class="hidden h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18M10.584 10.587A2.25 2.25 0 0 0 13.41 13.41M9.88 5.32A10.13 10.13 0 0 1 12 5.25c6.375 0 9.75 6.75 9.75 6.75a18.51 18.51 0 0 1-3.18 4.22M6.61 6.61A18.62 18.62 0 0 0 2.25 12s3.375 6.75 9.75 6.75a10.4 10.4 0 0 0 4.22-.9" />
                                </svg>
                                <span class="sr-only" data-password-toggle-text>Tampilkan password</span>
                            </button>
                        </div>
                    </div>

                    <label class="flex cursor-pointer items-start gap-3 text-sm leading-5 text-slate-600">
                        <input type="checkbox" name="remember" value="1" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <span>Ingat saya di perangkat ini</span>
                    </label>

                    <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-3.5 text-sm font-bold text-white shadow-lg shadow-blue-200 transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-200 active:bg-blue-800">
                        Masuk ke akun <span aria-hidden="true">→</span>
                    </button>
                </form>

                <div class="mt-7 border-t border-slate-100 pt-6 text-center text-sm text-slate-600">
                    Belum punya akun?
                    <a href="{{ route('parent.register') }}" class="font-bold text-blue-700 underline decoration-blue-200 underline-offset-4 transition hover:text-blue-900 hover:decoration-blue-700">Daftar wali murid</a>
                </div>
            </div>
        </div>
    </section>
@endsection
