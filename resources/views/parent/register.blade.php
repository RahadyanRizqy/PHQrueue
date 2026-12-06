@extends('layouts.app')

@section('title', 'Pendaftaran Wali Murid — PHQrueue')

@section('content')
    <section class="mx-auto max-w-2xl py-3 sm:py-8">
        <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl shadow-slate-200/70">
            <div class="bg-gradient-to-br from-blue-700 to-blue-500 px-6 py-7 text-white sm:px-8">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-blue-100 transition hover:text-white focus:outline-none focus:ring-2 focus:ring-white/70 focus:ring-offset-2 focus:ring-offset-blue-600">
                    <span aria-hidden="true">←</span> Kembali ke portal
                </a>
                <p class="mt-7 text-xs font-bold tracking-[0.16em] text-blue-100">PENGAMBILAN RAPOR</p>
                <h1 class="mt-2 text-3xl font-extrabold tracking-tight">Daftarkan wali murid</h1>
                <p class="mt-2 max-w-xl text-sm leading-6 text-blue-100">Isi data di bawah sebelum hari pembagian rapor. Nomor antrean dibuat setelah QR Code kelas dipindai.</p>
            </div>

            <div class="border-b border-slate-100 bg-slate-50 px-6 py-4 sm:px-8">
                <ol class="grid grid-cols-3 gap-2 text-center text-xs font-semibold text-slate-500 sm:text-sm">
                    <li class="rounded-lg bg-blue-100 px-2 py-2 text-blue-700"><span class="mr-1.5 inline-flex h-5 w-5 items-center justify-center rounded-full bg-blue-600 text-[11px] text-white">1</span>Data diri</li>
                    <li class="rounded-lg px-2 py-2"><span class="mr-1.5 inline-flex h-5 w-5 items-center justify-center rounded-full border border-slate-300 bg-white text-[11px]">2</span>Login</li>
                    <li class="rounded-lg px-2 py-2"><span class="mr-1.5 inline-flex h-5 w-5 items-center justify-center rounded-full border border-slate-300 bg-white text-[11px]">3</span>Pindai QR</li>
                </ol>
            </div>

            <div class="p-6 sm:p-8">
                @if ($errors->any())
                    <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                        <p class="font-bold">Periksa isian berikut:</p>
                        <ul class="mt-2 list-inside list-disc space-y-1 leading-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('parent.register.store') }}" class="space-y-8">
                    @csrf

                    <fieldset>
                        <legend class="text-base font-extrabold text-slate-900">Data wali dan siswa</legend>
                        <p class="mt-1 text-sm text-slate-500">Gunakan data yang mudah dikenali petugas sekolah.</p>
                        <div class="mt-5 grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="parent_name" class="mb-2 block text-sm font-bold text-slate-800">Nama wali murid</label>
                                <input id="parent_name" name="parent_name" type="text" value="{{ old('parent_name') }}" required autocomplete="name" placeholder="Contoh: Roy Suryo" @class(['w-full rounded-xl border px-4 py-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:ring-4', 'border-red-300 bg-red-50 focus:border-red-500 focus:ring-red-100' => $errors->has('parent_name'), 'border-slate-300 bg-white focus:border-blue-500 focus:ring-blue-100' => ! $errors->has('parent_name')])>
                            </div>
                            <div>
                                <label for="child_name" class="mb-2 block text-sm font-bold text-slate-800">Nama siswa</label>
                                <input id="child_name" name="child_name" type="text" value="{{ old('child_name') }}" required placeholder="Contoh: Rey Suryo" @class(['w-full rounded-xl border px-4 py-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:ring-4', 'border-red-300 bg-red-50 focus:border-red-500 focus:ring-red-100' => $errors->has('child_name'), 'border-slate-300 bg-white focus:border-blue-500 focus:ring-blue-100' => ! $errors->has('child_name')])>
                            </div>
                            <div>
                                <label for="class_id" class="mb-2 block text-sm font-bold text-slate-800">Kelas</label>
                                <select id="class_id" name="class_id" required @class(['w-full rounded-xl border px-4 py-3 text-sm text-slate-900 outline-none transition focus:ring-4', 'border-red-300 bg-red-50 focus:border-red-500 focus:ring-red-100' => $errors->has('class_id'), 'border-slate-300 bg-white focus:border-blue-500 focus:ring-blue-100' => ! $errors->has('class_id')])>
                                    <option value="">Pilih kelas siswa</option>
                                    @foreach ($classes as $class)
                                        <option value="{{ $class->id }}" @selected((string) old('class_id') === (string) $class->id)>Kelas {{ $class->class_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="phone_num" class="mb-2 block text-sm font-bold text-slate-800">Nomor HP aktif</label>
                                <input id="phone_num" name="phone_num" type="tel" value="{{ old('phone_num') }}" required autocomplete="tel" inputmode="tel" placeholder="Contoh: 081234567890" @class(['w-full rounded-xl border px-4 py-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:ring-4', 'border-red-300 bg-red-50 focus:border-red-500 focus:ring-red-100' => $errors->has('phone_num'), 'border-slate-300 bg-white focus:border-blue-500 focus:ring-blue-100' => ! $errors->has('phone_num')])>
                            </div>
                        </div>
                    </fieldset>

                    <fieldset class="border-t border-slate-100 pt-7">
                        <legend class="text-base font-extrabold text-slate-900">Akun untuk login</legend>
                        <p class="mt-1 text-sm text-slate-500">Simpan email dan password ini untuk hari pengambilan rapor.</p>
                        <div class="mt-5 grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="email" class="mb-2 block text-sm font-bold text-slate-800">Email</label>
                                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" inputmode="email" placeholder="nama@email.com" @class(['w-full rounded-xl border px-4 py-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:ring-4', 'border-red-300 bg-red-50 focus:border-red-500 focus:ring-red-100' => $errors->has('email'), 'border-slate-300 bg-white focus:border-blue-500 focus:ring-blue-100' => ! $errors->has('email')])>
                            </div>
                            <div>
                                <label for="password" class="mb-2 block text-sm font-bold text-slate-800">Password <span class="font-normal text-slate-500">(min. 6 karakter)</span></label>
                                <div class="relative">
                                    <input id="password" name="password" type="password" required minlength="6" autocomplete="new-password" placeholder="Buat password mudah diingat" @class(['w-full rounded-xl border px-4 py-3 pr-12 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:ring-4', 'border-red-300 bg-red-50 focus:border-red-500 focus:ring-red-100' => $errors->has('password'), 'border-slate-300 bg-white focus:border-blue-500 focus:ring-blue-100' => ! $errors->has('password')])>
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
                        </div>
                    </fieldset>

                    <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-3.5 text-sm font-bold text-white shadow-lg shadow-blue-200 transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-200 active:bg-blue-800">
                        Simpan data pendaftaran <span aria-hidden="true">→</span>
                    </button>
                </form>

                <div class="mt-7 border-t border-slate-100 pt-6 text-center text-sm text-slate-600">
                    Sudah pernah mendaftar?
                    <a href="{{ route('parent.login') }}" class="font-bold text-blue-700 underline decoration-blue-200 underline-offset-4 transition hover:text-blue-900 hover:decoration-blue-700">Login di sini</a>
                </div>
            </div>
        </div>
    </section>

    @if (session('registration_success'))
        <div id="registration-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 px-4 py-6" role="dialog" aria-modal="true" aria-labelledby="registration-modal-title">
            <div class="w-full max-w-md rounded-3xl bg-white p-6 text-center shadow-2xl sm:p-8">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                    <svg aria-hidden="true" class="h-9 w-9" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" />
                    </svg>
                </div>
                <p class="mt-5 text-xs font-bold tracking-[0.16em] text-emerald-700">PENDAFTARAN BERHASIL</p>
                <h2 id="registration-modal-title" class="mt-2 text-2xl font-extrabold text-slate-900">Data tersimpan</h2>
                <p class="mt-3 text-sm leading-6 text-slate-600">Gunakan email <span class="font-bold text-slate-800">{{ session('registered_email') }}</span> untuk login saat pengambilan rapor, lalu pindai QR Code kelas.</p>
                <div class="mt-6 grid gap-3">
                    <a href="{{ route('parent.login', ['email' => session('registered_email')]) }}" class="rounded-xl bg-blue-600 px-4 py-3 text-sm font-bold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-200">Menuju halaman login</a>
                    <button type="button" onclick="document.getElementById('registration-modal').remove()" class="rounded-xl px-4 py-2.5 text-sm font-bold text-slate-600 transition hover:bg-slate-100 focus:outline-none focus:ring-4 focus:ring-slate-200">Tutup</button>
                </div>
            </div>
        </div>
    @endif
@endsection
