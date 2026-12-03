@extends('layouts.app')

@section('title', 'PHQrueue — Sistem Antrean Pengambilan Rapor')

@section('content')
<div class="max-w-2xl mx-auto text-center py-6 sm:py-10">
    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-semibold border border-blue-200 mb-4">
        Pelita Hati QR Queue System Information &bull; Pelita Hati School
    </span>
    <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 tracking-tight mb-3">
        Selamat Datang di PHQrueue
    </h1>
    <!-- <p class="text-sm font-semibold uppercase tracking-widest text-blue-600 mb-3">
        Pelita Hati School
    </p> -->
    <p class="text-slate-600 text-base sm:text-lg mb-8">
        Silahkan daftar akun wali murid sebelum hari pengambilan rapor, kemudian login di hari pengambilan rapor untuk memindai QR Code kelas dan mendapatkan Queue Card antrean Anda ☺️🙏.
    </p>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 max-w-xl mx-auto text-left">
        <a href="{{ route('parent.register') }}" class="group p-6 rounded-2xl bg-white border border-slate-200 shadow-sm hover:border-blue-400 hover:shadow-md transition">
            <div class="text-xs font-semibold uppercase tracking-wider text-blue-600 mb-1">Report Card Distribution Day</div>
            <div class="text-lg font-bold text-slate-900 group-hover:text-blue-700 mb-2">Pendaftaran Wali Murid</div>
            <p class="text-sm text-slate-600 mb-4">
                Isi data wali murid, nama siswa, kelas, nomor HP, email, dan password sederhana.
            </p>
            <span class="inline-flex items-center text-sm font-semibold text-blue-600">
                Daftar Sekarang &rarr;
            </span>
        </a>

        <a href="{{ route('parent.login') }}" class="group p-6 rounded-2xl bg-blue-600 text-white shadow-sm hover:bg-blue-700 hover:shadow-md transition">
            <div class="text-xs font-semibold uppercase tracking-wider text-blue-200 mb-1">Report Card Distribution Day</div>
            <div class="text-lg font-bold mb-2">Login &amp; Scan QR Kelas</div>
            <p class="text-sm text-blue-100 mb-4">
                Masuk dengan email &amp; password terdaftar, scan QR kelas, lalu unduh Queue Card PNG.
            </p>
            <span class="inline-flex items-center text-sm font-semibold text-white">
                Login Wali Murid &rarr;
            </span>
        </a>
    </div>
</div>
@endsection
