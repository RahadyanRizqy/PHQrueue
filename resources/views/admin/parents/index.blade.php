@extends('layouts.admin')

@section('title', 'Kelola Wali Murid — Admin PHQrueue')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Kelola Wali Murid</h1>
        <p class="text-sm text-slate-600">
            Tambah, cari, edit, reset password langsung tanpa email verifikasi, atau hapus akun wali murid (satuan / terpilih / semua).
        </p>
    </div>

    @if ($totalParentsCount > 0)
        <form
            method="POST"
            action="{{ route('admin.parents.destroy-all') }}"
            onsubmit="return confirm('PERINGATAN: Hapus SEMUA {{ $totalParentsCount }} akun wali murid beserta seluruh antrean terkait?') && confirm('Konfirmasi sekali lagi: tindakan ini tidak dapat dibatalkan. Lanjutkan hapus semua wali murid?')"
        >
            @csrf
            @method('DELETE')
            <button
                type="submit"
                class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs sm:text-sm font-semibold shadow-sm cursor-pointer transition"
            >
                Hapus Semua Wali Murid ({{ $totalParentsCount }})
            </button>
        </form>
    @endif
</div>

{{-- Form Tambah Akun Wali Murid --}}
<details class="bg-white rounded-2xl border border-slate-200 shadow-sm" @if ($errors->hasAny(['parent_name', 'child_name', 'phone_num', 'email', 'password'])) open @endif>
    <summary class="px-5 py-3.5 text-sm font-bold text-blue-700 cursor-pointer select-none flex items-center justify-between">
        <span>+ Tambah Akun Wali Murid Baru</span>
        <span class="text-xs font-normal text-slate-500">Hanya disimpan ke tabel parents</span>
    </summary>
    <form method="POST" action="{{ route('admin.parents.store') }}" class="px-5 pb-5 pt-3 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
        @csrf
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Wali Murid</label>
            <input type="text" name="parent_name" value="{{ old('parent_name') }}" required placeholder="Contoh: Roy Suryo" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 outline-none">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Siswa</label>
            <input type="text" name="child_name" value="{{ old('child_name') }}" required placeholder="Contoh: Rey Suryo" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 outline-none">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Kelas</label>
            <select name="class_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white focus:border-blue-500 outline-none">
                <option value="">-- Pilih Kelas --</option>
                @foreach ($classes as $class)
                    <option value="{{ $class->id }}" @selected((string) old('class_id') === (string) $class->id)>Kelas {{ $class->class_name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">No. HP</label>
            <input type="tel" name="phone_num" value="{{ old('phone_num') }}" required placeholder="081234567890" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 outline-none">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Email Login</label>
            <input type="email" name="email" value="{{ old('email') }}" required placeholder="wali@email.com" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 outline-none">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Password (min. 6 karakter)</label>
            <input type="text" name="password" required minlength="6" placeholder="Password awal" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-500 outline-none">
        </div>
        <div class="sm:col-span-2 lg:col-span-3 flex justify-end pt-1">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold cursor-pointer transition">
                Simpan Akun Wali Murid
            </button>
        </div>
    </form>
</details>

{{-- Filter & Pencarian --}}
<form method="GET" action="{{ route('admin.parents.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-col sm:flex-row gap-3">
    <input
        type="text"
        name="q"
        value="{{ $search }}"
        placeholder="Cari nama wali murid, nama siswa, email login, atau no. HP..."
        class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none"
    >
    <select
        name="class_id"
        class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white focus:border-blue-500 outline-none"
    >
        <option value="">Semua Kelas</option>
        @foreach ($classes as $class)
            <option value="{{ $class->id }}" @selected((string) $classId === (string) $class->id)>
                Kelas {{ $class->class_name }}
            </option>
        @endforeach
    </select>
    <button type="submit" class="px-5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold cursor-pointer">
        Cari
    </button>
    @if ($search !== '' || $classId)
        <a href="{{ route('admin.parents.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-medium text-center">
            Reset
        </a>
    @endif
</form>

{{-- Form Bulk Delete Terpilih (terpisah agar tidak nested form) --}}
<form id="bulk-delete-parents-form" method="POST" action="{{ route('admin.parents.destroy-selected') }}" onsubmit="return confirm('Hapus semua akun wali murid yang dicentang beserta antrean terkait?')">
    @csrf
    @method('DELETE')
</form>

{{-- Tabel Data Wali Murid --}}
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    @if ($parents->isEmpty())
        <div class="p-10 text-center text-sm text-slate-500">
            Belum ada data wali murid yang cocok dengan filter pencarian.
        </div>
    @else
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs">
            <label class="inline-flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
                <input
                    type="checkbox"
                    id="select-all-parents"
                    class="rounded border-slate-300 text-blue-600"
                    onchange="document.querySelectorAll('.parent-row-checkbox').forEach(cb => cb.checked = this.checked); updateBulkParentBtn();"
                >
                <span>Pilih semua di halaman ini</span>
            </label>
            <button
                type="submit"
                form="bulk-delete-parents-form"
                id="btn-bulk-delete-selected"
                disabled
                class="px-3 py-1.5 rounded-lg bg-red-600 disabled:bg-slate-300 hover:bg-red-700 text-white font-semibold cursor-pointer disabled:cursor-not-allowed transition"
            >
                Hapus Terpilih (<span id="selected-parents-count">0</span>)
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3 w-10"></th>
                        <th class="px-4 py-3">Wali Murid &amp; Siswa</th>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-4 py-3">Email Login &amp; No. HP</th>
                        <th class="px-4 py-3">Status Antrean</th>
                        <th class="px-4 py-3">Reset Password Langsung</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($parents as $parent)
                        <tr class="align-top hover:bg-slate-50/70">
                            <td class="px-4 py-3.5">
                                <input
                                    type="checkbox"
                                    form="bulk-delete-parents-form"
                                    name="parent_ids[]"
                                    value="{{ $parent->id }}"
                                    class="parent-row-checkbox rounded border-slate-300 text-blue-600 mt-1"
                                    onchange="updateBulkParentBtn()"
                                >
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-slate-900">{{ $parent->parent_name }}</div>
                                <div class="text-xs text-slate-600">Siswa: {{ $parent->child_name }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex px-2.5 py-0.5 rounded-md bg-blue-50 text-blue-700 font-bold text-xs">
                                    {{ $parent->schoolClass->class_name }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-mono text-xs font-semibold text-slate-800">{{ $parent->email }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">{{ $parent->phone_num }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                @if ($parent->queue)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold text-xs">
                                        No. {{ $parent->queue->formatted_number }}
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400">Belum scan</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <form method="POST" action="{{ route('admin.parents.reset-password', $parent) }}" class="flex items-center gap-1.5">
                                    @csrf
                                    @method('PATCH')
                                    <input
                                        type="text"
                                        name="new_password"
                                        required
                                        minlength="6"
                                        placeholder="Password baru (min 6)"
                                        class="w-40 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs focus:border-blue-500 outline-none"
                                    >
                                    <button
                                        type="submit"
                                        class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold cursor-pointer whitespace-nowrap"
                                    >
                                        Ubah Password
                                    </button>
                                </form>
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <details class="relative inline-block text-left">
                                        <summary class="list-none px-2.5 py-1.5 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-100 text-xs font-semibold cursor-pointer">
                                            Edit
                                        </summary>
                                        <div class="fixed inset-0 z-40 bg-slate-900/50 flex items-center justify-center p-4" onclick="if (event.target === this) this.parentElement.removeAttribute('open')">
                                            <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md p-6">
                                                <div class="flex items-center justify-between mb-4">
                                                    <h3 class="font-bold text-slate-900">Edit Wali Murid</h3>
                                                    <button type="button" onclick="this.closest('details').removeAttribute('open')" class="text-slate-400 hover:text-slate-700 text-lg font-bold cursor-pointer">&times;</button>
                                                </div>
                                                <form method="POST" action="{{ route('admin.parents.update', $parent) }}" class="space-y-3">
                                                    @csrf
                                                    @method('PUT')
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Wali Murid</label>
                                                        <input type="text" name="parent_name" value="{{ $parent->parent_name }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Siswa</label>
                                                        <input type="text" name="child_name" value="{{ $parent->child_name }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-600 mb-1">Kelas</label>
                                                        <select name="class_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                                                            @foreach ($classes as $class)
                                                                <option value="{{ $class->id }}" @selected($parent->class_id === $class->id)>Kelas {{ $class->class_name }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-600 mb-1">No. HP</label>
                                                        <input type="text" name="phone_num" value="{{ $parent->phone_num }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-semibold text-slate-600 mb-1">Email Login</label>
                                                        <input type="email" name="email" value="{{ $parent->email }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                                    </div>
                                                    <div class="pt-2 flex justify-end gap-2">
                                                        <button type="button" onclick="this.closest('details').removeAttribute('open')" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-600 cursor-pointer">Batal</button>
                                                        <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer">Simpan Perubahan</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </details>

                                    <form method="POST" action="{{ route('admin.parents.destroy', $parent) }}" onsubmit="return confirm('Hapus data wali murid {{ addslashes($parent->parent_name) }}?')">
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
            {{ $parents->links() }}
        </div>
    @endif
</div>

<script>
    function updateBulkParentBtn() {
        const checkboxes = document.querySelectorAll('.parent-row-checkbox');
        const checked = Array.from(checkboxes).filter(cb => cb.checked).length;
        const btn = document.getElementById('btn-bulk-delete-selected');
        const countEl = document.getElementById('selected-parents-count');
        if (countEl) countEl.textContent = checked;
        if (btn) btn.disabled = checked === 0;
    }
</script>
@endsection
