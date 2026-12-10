@extends('layouts.admin')

@section('title', 'Ringkasan Admin — PHQrueue')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Ringkasan Dasbor Admin</h1>
        <p class="text-sm text-slate-600">Pantau pendaftaran wali murid dan progres antrean pengambilan rapor per kelas.</p>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.classes.index') }}" class="px-3.5 py-2 rounded-xl bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-semibold">
            Kelola QR Kelas
        </a>
        <a href="{{ route('admin.queues.index') }}" class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold">
            Kelola Antrean
        </a>
    </div>
</div>

<section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    <div class="max-w-2xl">
        <h2 class="text-base font-bold text-slate-900">Impor Data Wali Murid dari CSV</h2>
        <p class="mt-1 text-sm text-slate-600">
            Unggah CSV berisi nama wali, nama anak, kelas, nomor HP, email, dan password. Nama kelas harus sesuai dengan kelas yang sudah terdaftar (contoh: 1A).
        </p>
        <p class="mt-2 text-xs text-slate-500">
            Urutan header wajib: <code>parent name, child name, class of their child, phone num, email, password</code>. Baris kosong dilewati; jika ada baris tidak valid atau email duplikat, seluruh impor dibatalkan.
        </p>
        <form method="POST" action="{{ route('admin.parents.import') }}" enctype="multipart/form-data" class="mt-4 space-y-3">
            @csrf
            <label for="csv_file" class="block text-sm font-semibold text-slate-700">File CSV</label>
            <input id="csv_file" name="csv_file" type="file" accept=".csv,text/csv" required class="block w-full rounded-xl border border-slate-300 text-sm text-slate-700 file:mr-4 file:rounded-l-xl file:border-0 file:bg-slate-100 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
            @error('csv_file')
                <p class="text-sm text-rose-700">{{ $message }}</p>
            @enderror
            <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-200">
                Impor Akun Parent
            </button>
        </form>
    </div>
</section>

{{-- Kontrol Switch Layanan PHQrueue (Enable / Disable Portal Wali Murid) --}}
<div
    id="service-control-card"
    class="rounded-2xl border p-5 shadow-sm transition-colors duration-300 {{ $serviceEnabled ? 'bg-white border-emerald-200' : 'bg-rose-50/70 border-rose-300' }}"
>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-2.5">
                <h2 class="text-base font-bold text-slate-900">Kontrol Layanan Portal Wali Murid</h2>
                <span
                    id="service-status-badge"
                    class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold border transition-colors duration-300 {{ $serviceEnabled ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : 'bg-rose-100 text-rose-800 border-rose-200' }}"
                >
                    <span
                        id="service-status-dot"
                        class="w-2 h-2 rounded-full {{ $serviceEnabled ? 'bg-emerald-500 animate-pulse' : 'bg-rose-600' }}"
                    ></span>
                    <span id="service-status-label">{{ $serviceEnabled ? 'Layanan Aktif (ON)' : 'Layanan Dimatikan (OFF)' }}</span>
                </span>
            </div>
            <p id="service-desc-on" class="text-sm text-slate-600 {{ $serviceEnabled ? '' : 'hidden' }}">
                Portal wali murid terbuka seperti biasa (halaman utama, pendaftaran, login, dan scan QR aktif). Geser switch ke kiri untuk menutup layanan dan me-logout paksa semua sesi wali murid.
            </p>
            <p id="service-desc-off" class="text-sm text-slate-600 {{ $serviceEnabled ? 'hidden' : '' }}">
                Login, pendaftaran, dan portal wali murid sedang dinonaktifkan. Seluruh sesi wali murid di-logout paksa dan pengunjung diarahkan ke
                <a href="{{ route('service.off') }}" target="_blank" class="font-mono text-xs font-semibold text-rose-700 underline hover:text-rose-900">/off</a>.
                Geser switch ke kanan untuk membuka layanan kembali.
            </p>
        </div>

        <form
            id="service-switch-form"
            method="POST"
            action="{{ route('admin.service.toggle') }}"
            data-enabled="{{ $serviceEnabled ? '1' : '0' }}"
            class="flex items-center gap-3 shrink-0 self-start sm:self-center select-none"
        >
            @csrf
            @method('PATCH')
            <input id="service-enabled-input" type="hidden" name="enabled" value="{{ $serviceEnabled ? '0' : '1' }}">

            <span
                id="service-label-off"
                class="text-xs font-extrabold uppercase tracking-wider transition-colors duration-200 {{ $serviceEnabled ? 'text-slate-400' : 'text-rose-600' }}"
            >
                OFF
            </span>

            <button
                id="service-toggle-switch"
                type="submit"
                role="switch"
                aria-checked="{{ $serviceEnabled ? 'true' : 'false' }}"
                aria-label="{{ $serviceEnabled ? 'Matikan layanan PHQrueue' : 'Aktifkan layanan PHQrueue' }}"
                class="relative inline-flex items-center w-20 h-10 p-1 rounded-full border-2 shadow-inner cursor-pointer touch-none transition-all duration-300 ease-out focus:outline-none focus:ring-2 focus:ring-offset-2 {{ $serviceEnabled ? 'bg-gradient-to-r from-emerald-500 to-green-500 border-emerald-600/30 focus:ring-emerald-500' : 'bg-gradient-to-r from-rose-500 to-pink-500 border-rose-600/30 focus:ring-rose-500' }}"
            >
                <span class="sr-only">{{ $serviceEnabled ? 'Matikan layanan PHQrueue' : 'Aktifkan layanan PHQrueue' }}</span>

                {{-- Ikon Centang (kiri, terlihat saat ON) --}}
                <span
                    id="service-icon-on"
                    class="pointer-events-none absolute left-2.5 flex items-center justify-center text-white transition-opacity duration-200 {{ $serviceEnabled ? 'opacity-100' : 'opacity-0' }}"
                >
                    <svg class="w-4 h-4 drop-shadow-xs" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </span>

                {{-- Ikon Silang (kanan, terlihat saat OFF) --}}
                <span
                    id="service-icon-off"
                    class="pointer-events-none absolute right-2.5 flex items-center justify-center text-white transition-opacity duration-200 {{ $serviceEnabled ? 'opacity-0' : 'opacity-100' }}"
                >
                    <svg class="w-4 h-4 drop-shadow-xs" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </span>

                {{-- Knob Bulat 3D yang bisa diklik maupun digeser (drag) kiri-kanan --}}
                <span
                    id="service-switch-knob"
                    style="transform: translateX({{ $serviceEnabled ? '40px' : '0px' }});"
                    class="pointer-events-none relative z-10 inline-flex items-center justify-center w-7 h-7 rounded-full bg-gradient-to-b from-white to-slate-100 border border-white/80 shadow-[0_2px_6px_rgba(15,23,42,0.32)] transition-transform duration-300 ease-out"
                >
                    <span class="w-2.5 h-2.5 rounded-full bg-slate-200/70 shadow-inner"></span>
                </span>
            </button>

            <span
                id="service-label-on"
                class="text-xs font-extrabold uppercase tracking-wider transition-colors duration-200 {{ $serviceEnabled ? 'text-emerald-600' : 'text-slate-400' }}"
            >
                ON
            </span>
        </form>
    </div>

    <div
        id="service-live-feedback"
        class="hidden mt-4 px-3.5 py-2.5 rounded-xl text-xs font-semibold border transition-all duration-200"
    ></div>
</div>

<div class="mt-5 rounded-2xl border p-5 shadow-sm {{ $registrationEnabled ? 'border-blue-200 bg-white' : 'border-amber-300 bg-amber-50/70' }}">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-2.5">
                <h2 class="text-base font-bold text-slate-900">Pendaftaran Wali Murid</h2>
                <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $registrationEnabled ? 'border-blue-200 bg-blue-100 text-blue-800' : 'border-amber-200 bg-amber-100 text-amber-800' }}">
                    <span class="h-2 w-2 rounded-full {{ $registrationEnabled ? 'bg-blue-500' : 'bg-amber-500' }}"></span>
                    {{ $registrationEnabled ? 'Pendaftaran Dibuka' : 'Pendaftaran Ditutup' }}
                </span>
            </div>
            <p class="text-sm text-slate-600">
                @if ($registrationEnabled)
                    Wali murid baru dapat membuka formulir dan membuat akun. Tutup saat batas pendaftaran berakhir; login dan antrean wali murid terdaftar tetap berjalan.
                @else
                    Formulir pendaftaran tertutup. Wali murid yang sudah memiliki akun tetap dapat login dan menggunakan layanan antrean.
                @endif
            </p>
        </div>
        <form method="POST" action="{{ route('admin.registration.toggle') }}" class="shrink-0">
            @csrf
            @method('PATCH')
            <input type="hidden" name="enabled" value="{{ $registrationEnabled ? '0' : '1' }}">
            <button type="submit" class="inline-flex items-center justify-center rounded-xl px-4 py-2.5 text-sm font-bold text-white shadow-sm transition focus:outline-none focus:ring-4 {{ $registrationEnabled ? 'bg-amber-600 hover:bg-amber-700 focus:ring-amber-200' : 'bg-blue-600 hover:bg-blue-700 focus:ring-blue-200' }}">
                {{ $registrationEnabled ? 'Tutup pendaftaran' : 'Buka pendaftaran' }}
            </button>
        </form>
    </div>
</div>

{{-- Kartu Statistik --}}
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Kelas</div>
        <div class="text-3xl font-extrabold text-slate-900 mt-1">{{ $totalClasses }}</div>
        <div class="text-xs text-slate-500 mt-1">1A – 6B siap digunakan</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Wali Murid Terdaftar</div>
        <div class="text-3xl font-extrabold text-blue-600 mt-1">{{ $totalParents }}</div>
        <div class="text-xs text-slate-500 mt-1">Tersimpan di tabel parents</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Antrean Terbit (Report Card Distribution Day)</div>
        <div class="text-3xl font-extrabold text-emerald-600 mt-1">{{ $totalQueues }}</div>
        <div class="text-xs text-slate-500 mt-1">Hasil scan QR valid di tabel queues</div>
    </div>
</div>

{{-- Rekap Per Kelas --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
        <h2 class="font-bold text-slate-900">Rekap Per Kelas</h2>
        <span class="text-xs text-slate-500">Klik kelas untuk melihat daftar antrean</span>
    </div>
    <div class="p-5 grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3">
        @foreach ($classes as $class)
            <a href="{{ route('admin.queues.index', ['class_id' => $class->id]) }}" class="p-3.5 rounded-xl border border-slate-200 hover:border-blue-400 hover:bg-blue-50/40 transition">
                <div class="text-lg font-extrabold text-slate-900">{{ $class->class_name }}</div>
                <div class="text-xs text-slate-500 mt-1">Wali: <span class="font-semibold text-slate-700">{{ $class->parents_count }}</span></div>
                <div class="text-xs text-emerald-700 font-semibold">Antrean: {{ $class->queues_count }}</div>
            </a>
        @endforeach
    </div>
</div>

{{-- Scan Terbaru --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
        <h2 class="font-bold text-slate-900">Scan Antrean Terbaru</h2>
        <a href="{{ route('admin.queues.index') }}" class="text-xs font-semibold text-blue-600 hover:underline">Lihat semua &rarr;</a>
    </div>
    @if ($recentQueues->isEmpty())
        <div class="p-8 text-center text-sm text-slate-500">
            Belum ada nomor antrean yang terbit. Antrean akan muncul setelah wali murid memindai QR Code kelas pada saat Report Card Distribution Day.
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3">No. Antrean</th>
                        <th class="px-5 py-3">Kelas</th>
                        <th class="px-5 py-3">Wali Murid</th>
                        <th class="px-5 py-3">Siswa</th>
                        <th class="px-5 py-3">Waktu Scan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($recentQueues as $queue)
                        <tr>
                            <td class="px-5 py-3 font-extrabold text-slate-900">{{ $queue->formatted_number }}</td>
                            <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 font-semibold text-xs">{{ $queue->schoolClass->class_name }}</span></td>
                            <td class="px-5 py-3 font-medium text-slate-800">{{ $queue->parent->parent_name }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $queue->parent->child_name }}</td>
                            <td class="px-5 py-3 text-slate-500">{{ $queue->scanned_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
