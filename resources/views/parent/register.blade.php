@extends('layouts.app')

@section('title', 'Pendaftaran Wali Murid — PHQrueue')

@section('content')
<div class="max-w-lg mx-auto">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
        <div class="mb-6">
            <span class="inline-block px-2.5 py-1 rounded-md bg-blue-50 text-blue-700 text-xs font-semibold mb-2">
                Pelita Hati School &bull; Pendaftaran H-1 Report Card Distribution Day
            </span>
            <h1 class="text-2xl font-bold text-slate-900">Pendaftaran Wali Murid</h1>
            <p class="text-sm text-slate-600 mt-1">
                Data pendaftaran disimpan untuk login saat hari pengambilan rapor. Nomor antrean baru diterbitkan setelah scan QR Code kelas saat Report Card Distribution Day.
            </p>
        </div>

        @if ($errors->any())
            <div class="mb-5 p-4 rounded-xl bg-red-50 border border-red-200 text-sm text-red-700">
                <div class="font-semibold mb-1">Mohon periksa kembali isian Anda:</div>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('parent.register.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="parent_name" class="block text-sm font-semibold text-slate-700 mb-1">
                    Nama Wali Murid
                </label>
                <input
                    id="parent_name"
                    name="parent_name"
                    type="text"
                    value="{{ old('parent_name') }}"
                    required
                    placeholder="Contoh: Roy Suryo"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none"
                >
            </div>

            <div>
                <label for="child_name" class="block text-sm font-semibold text-slate-700 mb-1">
                    Nama Siswa
                </label>
                <input
                    id="child_name"
                    name="child_name"
                    type="text"
                    value="{{ old('child_name') }}"
                    required
                    placeholder="Contoh: Rey Suryo"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none"
                >
            </div>

            <div>
                <label for="class_id" class="block text-sm font-semibold text-slate-700 mb-1">
                    Kelas
                </label>
                <select
                    id="class_id"
                    name="class_id"
                    required
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none"
                >
                    <option value="">-- Pilih Kelas --</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}" @selected((string) old('class_id') === (string) $class->id)>
                            Kelas {{ $class->class_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="phone_num" class="block text-sm font-semibold text-slate-700 mb-1">
                    No. HP
                </label>
                <input
                    id="phone_num"
                    name="phone_num"
                    type="tel"
                    value="{{ old('phone_num') }}"
                    required
                    placeholder="Contoh: 081234567890"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none"
                >
            </div>

            <div>
                <label for="email" class="block text-sm font-semibold text-slate-700 mb-1">
                    Email
                </label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    placeholder="Contoh: roysuryo@gmail.com"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none"
                >
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-slate-700 mb-1">
                    Password <span class="font-normal text-slate-500">(minimal 6 karakter)</span>
                </label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    minlength="6"
                    placeholder="Buat password sederhana yang mudah diingat"
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none"
                >
            </div>

            <button
                type="submit"
                class="w-full mt-2 py-3 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm shadow-sm cursor-pointer transition"
            >
                Simpan Data Pendaftaran
            </button>
        </form>

        <div class="mt-5 pt-5 border-t border-slate-100 text-center text-sm text-slate-600">
            Sudah mendaftar sebelumnya?
            <a href="{{ route('parent.login') }}" class="font-semibold text-blue-600 hover:underline">
                Login di sini
            </a>
        </div>
    </div>
</div>

{{-- Modal Pop-up "Data tersimpan" --}}
@if (session('registration_success'))
    <div id="registration-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 px-4">
        <div class="bg-white rounded-2xl shadow-xl max-w-sm w-full p-6 text-center border border-slate-200">
            <div class="w-14 h-14 rounded-full bg-emerald-100 text-emerald-600 mx-auto flex items-center justify-center mb-4">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <h2 class="text-xl font-bold text-slate-900 mb-1">Data tersimpan</h2>
            <p class="text-sm text-slate-600 mb-5">
                Pendaftaran wali murid berhasil disimpan. Silakan login menggunakan email
                <span class="font-semibold text-slate-800">{{ session('registered_email') }}</span>
                pada hari pengambilan rapor untuk memindai QR Code kelas.
            </p>
            <div class="flex flex-col gap-2">
                <a
                    href="{{ route('parent.login', ['email' => session('registered_email')]) }}"
                    class="w-full py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm transition"
                >
                    Menuju Halaman Login
                </a>
                <button
                    type="button"
                    onclick="document.getElementById('registration-modal').remove()"
                    class="w-full py-2 px-4 rounded-xl text-slate-600 hover:bg-slate-100 text-sm font-medium cursor-pointer transition"
                >
                    Tutup
                </button>
            </div>
        </div>
    </div>
@endif
@endsection
