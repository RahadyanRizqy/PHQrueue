@extends('layouts.app')

@section('title', 'Antrean Wali Murid — PHQrueue')

@section('content')
<div class="max-w-xl mx-auto space-y-6">
    {{-- Info Ringkas Akun Wali Murid --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Wali Murid Terdaftar</div>
            <div class="text-lg font-bold text-slate-900">{{ $parent->parent_name }}</div>
            <div class="text-sm text-slate-600">
                Siswa: <span class="font-medium text-slate-800">{{ $parent->child_name }}</span>
            </div>
        </div>
        <div class="inline-flex items-center self-start sm:self-center px-3.5 py-1.5 rounded-xl bg-blue-50 border border-blue-200 text-blue-800 font-bold text-sm">
            Kelas {{ $parent->schoolClass->class_name }}
        </div>
    </div>

    {{-- Error Alert (Server-side maupun JS Scan) --}}
    @if ($errors->any())
        <div class="p-4 rounded-xl bg-red-50 border border-red-300 text-red-800 text-sm font-medium flex items-start gap-3">
            <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
            </svg>
            <div>{{ $errors->first() }}</div>
        </div>
    @endif

    <div id="qr-scan-error" class="hidden p-4 rounded-xl bg-red-50 border border-red-300 text-red-800 text-sm font-medium flex items-start gap-3">
        <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
        </svg>
        <div id="qr-scan-error-text"></div>
    </div>

    @if ($queue)
        {{-- Tampilan Kotak Queue Card --}}
        <div class="bg-white rounded-2xl border-2 border-slate-800 shadow-md overflow-hidden">
            <div class="h-2 bg-blue-600 w-full"></div>
            <div class="px-6 py-8 sm:px-10 sm:py-10 text-center">
                <div class="text-xs sm:text-sm font-bold uppercase tracking-widest text-blue-600 mb-1">
                    Pelita Hati School
                </div>
                <div class="text-sm sm:text-base font-bold uppercase tracking-widest text-slate-500">
                    Queue Card
                </div>

                <div class="my-4 text-7xl sm:text-8xl font-black tracking-tight text-slate-900 leading-none">
                    {{ $queue->formatted_number }}
                </div>

                <div class="text-lg sm:text-xl font-bold tracking-wide text-slate-700">
                    CLASS &ndash; {{ $queue->schoolClass->class_name }}
                </div>

                <div class="mt-8 pt-5 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-2 text-sm sm:text-base text-slate-800">
                    <div><span class="font-semibold text-slate-500">Parent:</span> {{ $queue->parent->parent_name }}</div>
                    <div><span class="font-semibold text-slate-500">Student:</span> {{ $queue->parent->child_name }}</div>
                </div>
            </div>
        </div>

        {{-- Tombol Download PNG & Preview Gambar PNG --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
            <a
                href="{{ route('parent.queue.download') }}"
                class="w-full inline-flex items-center justify-center gap-2 py-3.5 px-5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-base shadow-sm transition"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3" />
                </svg>
                Download PNG
            </a>

            <details class="group">
                <summary class="text-xs font-semibold text-slate-500 cursor-pointer hover:text-slate-700 select-none text-center">
                    Lihat pratinjau file gambar PNG Queue Card
                </summary>
                <div class="mt-3 p-2 bg-slate-50 rounded-xl border border-slate-200">
                    <img
                        src="{{ route('parent.queue.image', ['v' => $queue->updated_at?->timestamp]) }}"
                        alt="Queue Card {{ $queue->formatted_number }}"
                        class="w-full h-auto rounded-lg"
                    >
                </div>
            </details>

            <p class="text-xs text-center text-slate-500">
                Tercatat pada {{ $queue->scanned_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB.
                Tunjukkan Queue Card ini kepada wali kelas saat giliran Anda dipanggil bila diminta.
            </p>
        </div>
    @else
        {{-- UI Sangat Sederhana: Tombol Utama Scan QR + Input Manual --}}
        <div
            id="qr-scanner-root"
            data-scan-url="{{ route('parent.queue.scan') }}"
            class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 text-center space-y-5"
        >
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Ambil Nomor Antrean</h1>
                <p class="text-sm text-slate-600 mt-1">
                    Silakan scan QR Code resmi untuk <span class="font-semibold text-slate-800">Kelas {{ $parent->schoolClass->class_name }}</span>.
                </p>
            </div>

            <div id="qr-https-warning" class="hidden text-left text-xs text-amber-900 bg-amber-50 border border-amber-300 rounded-xl p-3.5">
                <strong>Info Akses Kamera Live:</strong> Halaman ini sedang dibuka via <code>HTTP</code> non-localhost sehingga browser memblokir kamera live. Untuk kamera live di HP/laptop lain, buka melalui <strong>HTTPS</strong> — atau langsung gunakan tombol <strong>Foto QR (Kamera HP / Galeri)</strong> di bawah ini yang tetap berfungsi tanpa HTTPS.
            </div>

            <button
                id="btn-start-scan"
                type="button"
                class="w-full py-5 px-6 rounded-2xl bg-blue-600 hover:bg-blue-700 active:scale-[0.99] text-white font-extrabold text-xl shadow-md flex items-center justify-center gap-3 cursor-pointer transition"
            >
                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7V5a2 2 0 012-2h2m10 0h2a2 2 0 012 2v2m0 10v2a2 2 0 01-2 2h-2M7 21H5a2 2 0 01-2-2v-2M7 7h3v3H7V7zm7 0h3v3h-3V7zM7 14h3v3H7v-3zm7 3h3m-3-3h.01M17 14h.01" />
                </svg>
                <span>Scan QR</span>
            </button>

            {{-- Alternatif Foto QR via Kamera Native HP / Upload Gambar (tetap jalan di HTTP maupun HTTPS) --}}
            <div>
                <label
                    for="qr-file-input"
                    class="w-full py-3 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-800 font-semibold text-sm flex items-center justify-center gap-2 cursor-pointer transition"
                >
                    <svg class="w-5 h-5 text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>Foto QR (Kamera HP / Galeri)</span>
                </label>
                <input
                    id="qr-file-input"
                    type="file"
                    accept="image/*"
                    capture="environment"
                    class="hidden"
                >
                <div id="qr-file-decoder" class="hidden"></div>
            </div>

            <div id="qr-reader-wrap" class="hidden space-y-3">
                <div id="qr-reader" class="w-full max-w-sm mx-auto overflow-hidden rounded-xl border-2 border-blue-500 bg-black"></div>
                <button
                    id="btn-stop-scan"
                    type="button"
                    class="hidden px-4 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-800 text-sm font-semibold cursor-pointer transition"
                >
                    Tutup Kamera
                </button>
            </div>

            <div id="qr-scan-status" class="hidden text-sm font-medium text-blue-700 bg-blue-50 border border-blue-200 rounded-xl px-4 py-2.5"></div>

            {{-- Input Manual class_code untuk testing / perangkat tanpa kamera --}}
            <div class="pt-5 border-t border-slate-200 text-left">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">
                    Input Manual Kode Kelas (Testing / Tanpa Kamera)
                </div>
                <form method="POST" action="{{ route('parent.queue.scan') }}" class="flex flex-col sm:flex-row gap-2">
                    @csrf
                    <input
                        type="text"
                        name="class_code"
                        value="{{ old('class_code') }}"
                        required
                        placeholder="Masukkan class_code (misal: PHQ-2A-...)"
                        class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none"
                    >
                    <button
                        type="submit"
                        class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold cursor-pointer transition"
                    >
                        Kirim Kode
                    </button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
