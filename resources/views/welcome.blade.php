@extends('layouts.app')

@section('title', 'PHQrueue — Antrean Pengambilan Rapor')

@section('content')
    <section class="mx-auto max-w-3xl py-4 sm:py-10">
        <div class="relative overflow-hidden rounded-3xl border border-blue-100 bg-gradient-to-br from-white via-blue-50 to-emerald-50 px-6 py-10 shadow-xl shadow-blue-100/60 sm:px-10 sm:py-14">
            <div class="absolute -right-16 -top-16 h-52 w-52 rounded-full bg-blue-200/40 blur-3xl"></div>
            <div class="absolute -bottom-20 -left-16 h-48 w-48 rounded-full bg-emerald-200/40 blur-3xl"></div>

            <div class="relative text-center">
                <span class="inline-flex items-center gap-2 rounded-full border border-blue-200 bg-white/85 px-3 py-1.5 text-xs font-bold tracking-wide text-blue-700 shadow-sm">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    PELITA HATI SCHOOL
                </span>
                <h1 class="mt-5 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-5xl">
                    Antrean rapor, lebih tertata.
                </h1>
                <p class="mx-auto mt-4 max-w-2xl text-base leading-7 text-slate-600 sm:text-lg">
                    Daftarkan data wali murid lebih dahulu. Saat pengambilan rapor, login dan pindai QR Code kelas untuk memperoleh Queue Card.
                </p>
            </div>

            <div class="relative mt-8 grid gap-4 sm:grid-cols-2">
                @if ($registrationEnabled)
                    <a href="{{ route('parent.register') }}" class="group rounded-2xl border border-blue-200 bg-white p-6 text-left shadow-sm transition duration-200 hover:-translate-y-1 hover:border-blue-400 hover:shadow-lg hover:shadow-blue-100 focus:outline-none focus:ring-4 focus:ring-blue-200">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-100 text-blue-700">
                            <svg aria-hidden="true" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5a4.5 4.5 0 1 0 0 9 4.5 4.5 0 0 0 0-9ZM4.5 20.25a7.5 7.5 0 0 1 15 0" />
                            </svg>
                        </span>
                        <p class="mt-5 text-xs font-bold tracking-widest text-blue-600">LANGKAH 1</p>
                        <h2 class="mt-1 text-xl font-bold text-slate-900 group-hover:text-blue-700">Daftar wali murid</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Simpan data wali murid dan siswa sebelum hari pembagian rapor.</p>
                        <span class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-blue-700">Mulai pendaftaran <span aria-hidden="true">→</span></span>
                    </a>
                @else
                    <div class="rounded-2xl border border-slate-200 bg-slate-100 p-6 text-left shadow-sm" aria-disabled="true">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-200 text-slate-500">
                            <svg aria-hidden="true" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5a4.5 4.5 0 1 0 0 9 4.5 4.5 0 0 0 0-9ZM4.5 20.25a7.5 7.5 0 0 1 15 0" />
                            </svg>
                        </span>
                        <p class="mt-5 text-xs font-bold tracking-widest text-slate-500">LANGKAH 1</p>
                        <h2 class="mt-1 text-xl font-bold text-slate-600">Pendaftaran telah ditutup</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-500">Masa pendaftaran wali murid sudah berakhir. Bila sudah memiliki akun, silakan gunakan login.</p>
                        <span class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-slate-500">Pendaftaran tidak tersedia</span>
                    </div>
                @endif
                <a href="{{ route('parent.login') }}" class="group rounded-2xl bg-slate-900 p-6 text-left shadow-lg shadow-slate-300 transition duration-200 hover:-translate-y-1 hover:bg-slate-800 focus:outline-none focus:ring-4 focus:ring-slate-300">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/15 text-white">
                        <svg aria-hidden="true" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.625a3.75 3.75 0 0 0-7.5 0V9m-2.25 0h12A1.5 1.5 0 0 1 19.5 10.5v8.25a1.5 1.5 0 0 1-1.5 1.5H6a1.5 1.5 0 0 1-1.5-1.5V10.5A1.5 1.5 0 0 1 6 9Z" />
                        </svg>
                    </span>
                    <p class="mt-5 text-xs font-bold tracking-widest text-blue-200">LANGKAH 2</p>
                    <h2 class="mt-1 text-xl font-bold text-white">Login dan pindai QR</h2>
                    <p class="mt-2 text-sm leading-6 text-slate-300">Masuk pada hari pengambilan rapor, lalu dapatkan nomor antrean kelas.</p>
                    <span class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-white">Login sekarang <span aria-hidden="true">→</span></span>
                </a>
            </div>

            <div class="relative mt-7 flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-sm text-slate-600">
                <span class="inline-flex items-center gap-2"><span class="text-emerald-600">✓</span> Data tersimpan aman</span>
                <span class="inline-flex items-center gap-2"><span class="text-emerald-600">✓</span> Nomor antrean per kelas</span>
                <span class="inline-flex items-center gap-2"><span class="text-emerald-600">✓</span> Queue Card siap unduh</span>
            </div>
        </div>
    </section>
@endsection
