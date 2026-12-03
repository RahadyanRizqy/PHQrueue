@extends('layouts.admin')

@section('title', 'Kelola & Modifikasi Antrean — Admin PHQrueue')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Kelola &amp; Modifikasi Antrean</h1>
        <p class="text-sm text-slate-600">
            Tambah antrean manual, edit nomor antrean (cek anti-duplikat &amp; sinkronisasi ulang PNG Queue Card), atau hapus entri bermasalah.
        </p>
    </div>

    @if ($totalQueuesCount > 0)
        <form
            method="POST"
            action="{{ route('admin.queues.destroy-all') }}"
            onsubmit="return confirm('Hapus SEMUA {{ $totalQueuesCount }} antrean{{ $classId ? ' pada kelas yang dipilih' : '' }} beserta file PNG Queue Card-nya?')"
        >
            @csrf
            @method('DELETE')
            @if ($classId)
                <input type="hidden" name="class_id" value="{{ $classId }}">
            @endif
            <button
                type="submit"
                class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs sm:text-sm font-semibold shadow-sm cursor-pointer transition"
            >
                Hapus Semua Antrean{{ $classId ? ' Kelas Ini' : '' }} ({{ $totalQueuesCount }})
            </button>
        </form>
    @endif
</div>

{{-- Form Tambah Antrean Manual --}}
<details class="bg-white rounded-2xl border border-slate-200 shadow-sm" @if ($errors->hasAny(['parent_id', 'queue_number'])) open @endif>
    <summary class="px-5 py-3.5 text-sm font-bold text-blue-700 cursor-pointer select-none flex items-center justify-between">
        <span>+ Tambah Antrean Manual</span>
        <span class="text-xs font-normal text-slate-500">{{ $availableParents->count() }} wali murid belum memiliki antrean</span>
    </summary>
    <div class="px-5 pb-5 pt-3 border-t border-slate-100">
        @if ($availableParents->isEmpty())
            <p class="text-sm text-slate-500">
                Semua wali murid{{ $classId ? ' di kelas ini' : '' }} sudah memiliki nomor antrean, atau belum ada wali murid yang terdaftar.
                <a href="{{ route('admin.parents.index') }}" class="text-blue-600 font-semibold hover:underline">Kelola Wali Murid &rarr;</a>
            </p>
        @else
            <form method="POST" action="{{ route('admin.queues.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                @csrf
                <div class="sm:col-span-6">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Pilih Wali Murid (Belum Dapat Antrean)</label>
                    <select name="parent_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-blue-500 outline-none">
                        <option value="">-- Pilih Wali Murid --</option>
                        @foreach ($availableParents as $p)
                            <option value="{{ $p->id }}" @selected((string) old('parent_id') === (string) $p->id)>
                                [Kelas {{ $p->schoolClass->class_name }}] {{ $p->parent_name }} — Siswa: {{ $p->child_name }} ({{ $p->email }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-3">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Nomor Antrean (Opsional)</label>
                    <input
                        type="number"
                        name="queue_number"
                        min="1"
                        max="9999"
                        value="{{ old('queue_number') }}"
                        placeholder="Kosong = otomatis"
                        class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 outline-none"
                    >
                </div>
                <div class="sm:col-span-3">
                    <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold cursor-pointer transition">
                        Terbitkan Antrean
                    </button>
                </div>
            </form>
        @endif
    </div>
</details>

{{-- Filter Kelas & Pencarian --}}
<form method="GET" action="{{ route('admin.queues.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-col sm:flex-row gap-3">
    <select
        name="class_id"
        class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white focus:border-blue-500 outline-none"
    >
        <option value="">Semua Kelas</option>
        @foreach ($classes as $class)
            <option value="{{ $class->id }}" @selected((string) $classId === (string) $class->id)>
                Kelas {{ $class->class_name }} ({{ $class->queues_count }} antrean)
            </option>
        @endforeach
    </select>
    <input
        type="text"
        name="q"
        value="{{ $search }}"
        placeholder="Cari nomor antrean, nama wali murid, nama siswa, atau email..."
        class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none"
    >
    <button type="submit" class="px-5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold cursor-pointer">
        Filter
    </button>
    @if ($search !== '' || $classId)
        <a href="{{ route('admin.queues.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-medium text-center">
            Reset
        </a>
    @endif
</form>

{{-- Tabel Antrean --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    @if ($queues->isEmpty())
        <div class="p-10 text-center text-sm text-slate-500">
            Belum ada antrean pada filter yang dipilih.
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">No. Antrean</th>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-4 py-3">Wali Murid &amp; Siswa</th>
                        <th class="px-4 py-3">Waktu Scan</th>
                        <th class="px-4 py-3">Modifikasi Nomor (Anti-Duplikat)</th>
                        <th class="px-4 py-3 text-right">Queue Card &amp; Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($queues as $queue)
                        <tr class="align-middle hover:bg-slate-50/70">
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center justify-center w-12 h-10 rounded-xl bg-slate-900 text-white font-black text-lg">
                                    {{ $queue->formatted_number }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="px-2.5 py-1 rounded-md bg-blue-50 text-blue-700 font-bold text-xs">
                                    {{ $queue->schoolClass->class_name }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-slate-900">{{ $queue->parent->parent_name }}</div>
                                <div class="text-xs text-slate-600">Siswa: {{ $queue->parent->child_name }}</div>
                                <div class="text-[11px] font-mono text-slate-400">{{ $queue->parent->email }}</div>
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-600 whitespace-nowrap">
                                {{ $queue->scanned_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                            </td>
                            <td class="px-4 py-3.5">
                                <form method="POST" action="{{ route('admin.queues.update', $queue) }}" class="flex items-center gap-1.5">
                                    @csrf
                                    @method('PATCH')
                                    <input
                                        type="number"
                                        name="queue_number"
                                        min="1"
                                        max="9999"
                                        value="{{ $queue->queue_number }}"
                                        required
                                        class="w-20 rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm font-bold text-center focus:border-blue-500 outline-none"
                                    >
                                    <button
                                        type="submit"
                                        class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer whitespace-nowrap"
                                    >
                                        Simpan &amp; Sync PNG
                                    </button>
                                </form>
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a
                                        href="{{ route('admin.queues.image', ['queue' => $queue, 'v' => $queue->updated_at?->timestamp]) }}"
                                        target="_blank"
                                        class="px-2.5 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-100 text-xs font-semibold"
                                    >
                                        Lihat PNG
                                    </a>
                                    <a
                                        href="{{ route('admin.queues.download', $queue) }}"
                                        class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold"
                                    >
                                        Download
                                    </a>
                                    <form method="POST" action="{{ route('admin.queues.destroy', $queue) }}" onsubmit="return confirm('Hapus antrean #{{ $queue->formatted_number }} ({{ addslashes($queue->parent->parent_name) }})?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-xs font-semibold cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 border-t border-slate-200">
            {{ $queues->links() }}
        </div>
    @endif
</div>
@endsection
