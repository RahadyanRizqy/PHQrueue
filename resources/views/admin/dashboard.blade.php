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
