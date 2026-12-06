@extends('layouts.app')

@section('title', 'Pendaftaran Ditutup — PHQrueue')

@section('content')
    <section class="mx-auto flex max-w-lg justify-center py-10 sm:py-16">
        <div class="w-full rounded-3xl border border-amber-200 bg-white p-8 text-center shadow-xl shadow-amber-100/50 sm:p-10">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl border border-amber-200 bg-amber-50 text-amber-600">
                <svg aria-hidden="true" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3h.008v.008H12v-.008ZM10.3 3.9 2.5 18a1.5 1.5 0 0 0 1.3 2.25h16.4A1.5 1.5 0 0 0 21.5 18L13.7 3.9a1.95 1.95 0 0 0-3.4 0Z" />
                </svg>
            </div>
            <span class="mt-6 inline-flex rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-800">PENDAFTARAN DITUTUP</span>
            <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Masa pendaftaran sudah berakhir</h1>
            <p class="mt-3 text-sm leading-6 text-slate-600 sm:text-base">Pendaftaran wali murid tidak tersedia saat ini. Bila sudah memiliki akun, silakan login untuk melanjutkan.</p>
            <div class="mt-7 grid gap-3 sm:grid-cols-2">
                <a href="{{ route('parent.login') }}" class="rounded-xl bg-blue-600 px-4 py-3 text-sm font-bold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-200">Login wali murid</a>
                <a href="{{ route('home') }}" class="rounded-xl border border-slate-300 px-4 py-3 text-sm font-bold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-4 focus:ring-slate-200">Kembali ke portal</a>
            </div>
        </div>
    </section>
@endsection
