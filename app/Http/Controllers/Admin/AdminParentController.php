<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ParentUser;
use App\Models\SchoolClass;
use App\Services\QueueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminParentController extends Controller
{
    public function __construct(
        protected QueueService $queueService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $classId = $request->query('class_id');

        $parents = ParentUser::query()
            ->with(['schoolClass', 'queue'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('parent_name', 'like', "%{$search}%")
                        ->orWhere('child_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone_num', 'like', "%{$search}%");
                });
            })
            ->when($classId, fn ($query) => $query->where('class_id', (int) $classId))
            ->orderBy('class_id')
            ->orderBy('parent_name')
            ->paginate(20)
            ->withQueryString();

        $classes = SchoolClass::orderBy('class_name')->get();
        $totalParentsCount = ParentUser::count();

        return view('admin.parents.index', compact('parents', 'classes', 'search', 'classId', 'totalParentsCount'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'parent_name' => ['required', 'string', 'max:255'],
            'child_name' => ['required', 'string', 'max:255'],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'phone_num' => ['required', 'string', 'max:30'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:parents,email'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
        ], [
            'parent_name.required' => 'Nama Wali Murid wajib diisi.',
            'child_name.required' => 'Nama Siswa wajib diisi.',
            'class_id.required' => 'Kelas wajib dipilih.',
            'phone_num.required' => 'No. HP wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email tersebut sudah terdaftar.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
        ]);

        $parent = ParentUser::create([
            'parent_name' => trim($validated['parent_name']),
            'child_name' => trim($validated['child_name']),
            'class_id' => (int) $validated['class_id'],
            'phone_num' => trim($validated['phone_num']),
            'email' => strtolower(trim($validated['email'])),
            'password' => $validated['password'],
        ]);

        return back()->with('status', "Akun wali murid \"{$parent->parent_name}\" ({$parent->email}) berhasil ditambahkan.");
    }

    /**
     * Full Authority: Admin langsung mengubah/mereset password wali murid
     * tanpa mekanisme pengiriman email verifikasi.
     */
    public function resetPassword(Request $request, ParentUser $parent): RedirectResponse
    {
        $validated = $request->validate([
            'new_password' => ['required', 'string', 'min:6', 'max:100'],
        ], [
            'new_password.required' => 'Password baru wajib diisi.',
            'new_password.min' => 'Password baru minimal 6 karakter.',
        ]);

        $parent->password = $validated['new_password'];
        $parent->save();

        return back()->with('status', sprintf(
            'Password wali murid "%s" (%s) berhasil diubah langsung tanpa verifikasi email. Password baru: %s',
            $parent->parent_name,
            $parent->email,
            $validated['new_password']
        ));
    }

    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ], [
            'csv_file.required' => 'Pilih file CSV yang akan diimpor.',
            'csv_file.mimes' => 'File harus berformat CSV.',
            'csv_file.max' => 'Ukuran file CSV maksimal 10 MB.',
        ]);

        $handle = fopen($validated['csv_file']->getRealPath(), 'r');

        if ($handle === false) {
            return back()->withErrors(['csv_file' => 'File CSV tidak dapat dibaca.']);
        }

        $headers = fgetcsv($handle);
        $expectedHeaders = ['parent name', 'child name', 'class of their child', 'phone num', 'email', 'password'];
        $normalizedHeaders = is_array($headers)
            ? array_map(static fn (?string $header): string => strtolower(trim((string) $header)), $headers)
            : [];

        if (isset($normalizedHeaders[0])) {
            $normalizedHeaders[0] = preg_replace('/^\\xEF\\xBB\\xBF/', '', $normalizedHeaders[0]) ?? $normalizedHeaders[0];
        }

        if ($normalizedHeaders !== $expectedHeaders) {
            fclose($handle);

            return back()->withErrors([
                'csv_file' => 'Header CSV harus berurutan: parent name, child name, class of their child, phone num, email, password.',
            ]);
        }

        $classes = SchoolClass::query()->pluck('id', 'class_name');
        $existingEmails = ParentUser::query()->pluck('email')->mapWithKeys(
            static fn (string $email): array => [strtolower($email) => true]
        )->all();
        $seenEmails = [];
        $parents = [];
        $errors = [];
        $rowNumber = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;

            if ($row === [null] || $row === []) {
                continue;
            }

            if (count($row) !== count($expectedHeaders)) {
                $errors[] = "Baris {$rowNumber}: jumlah kolom tidak sesuai.";

                continue;
            }

            [$parentName, $childName, $className, $phoneNumber, $email, $password] = array_map(
                static fn (?string $value): string => trim((string) $value),
                $row
            );
            $email = strtolower($email);
            $className = strtoupper($className);

            $validator = validator([
                'parent_name' => $parentName,
                'child_name' => $childName,
                'phone_num' => $phoneNumber,
                'email' => $email,
                'password' => $password,
            ], [
                'parent_name' => ['required', 'string', 'max:255'],
                'child_name' => ['required', 'string', 'max:255'],
                'phone_num' => ['required', 'string', 'max:30'],
                'email' => ['required', 'email', 'max:255'],
                'password' => ['required', 'string', 'min:6', 'max:100'],
            ]);

            if ($validator->fails()) {
                $errors[] = "Baris {$rowNumber}: ".implode(' ', $validator->errors()->all());

                continue;
            }

            if (! $classes->has($className)) {
                $errors[] = "Baris {$rowNumber}: kelas \"{$className}\" tidak ditemukan.";

                continue;
            }

            if (isset($existingEmails[$email]) || isset($seenEmails[$email])) {
                $errors[] = "Baris {$rowNumber}: email \"{$email}\" sudah terdaftar atau duplikat.";

                continue;
            }

            $seenEmails[$email] = true;
            $parents[] = [
                'parent_name' => $parentName,
                'child_name' => $childName,
                'phone_num' => $phoneNumber,
                'email' => $email,
                'password' => $password,
                'class_id' => $classes[$className],
            ];
        }

        fclose($handle);

        if ($rowNumber === 1) {
            $errors[] = 'CSV tidak berisi data parent.';
        }

        if ($errors !== []) {
            return back()->withErrors(['csv_file' => implode(' ', $errors)]);
        }

        DB::transaction(function () use ($parents): void {
            foreach ($parents as $parent) {
                ParentUser::create($parent);
            }
        });

        return back()->with('status', count($parents).' akun wali murid berhasil diimpor.');
    }

    public function update(Request $request, ParentUser $parent): RedirectResponse
    {
        $validated = $request->validate([
            'parent_name' => ['required', 'string', 'max:255'],
            'child_name' => ['required', 'string', 'max:255'],
            'phone_num' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255', Rule::unique('parents', 'email')->ignore($parent->id)],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
        ]);

        $newClassId = (int) $validated['class_id'];
        if ($parent->queue && $newClassId !== (int) $parent->class_id) {
            return back()->withErrors([
                'class_id' => 'Wali murid ini sudah memiliki nomor antrean. Hapus antrean terlebih dahulu sebelum memindahkan kelas.',
            ]);
        }

        $parent->update([
            'parent_name' => trim($validated['parent_name']),
            'child_name' => trim($validated['child_name']),
            'phone_num' => trim($validated['phone_num']),
            'email' => strtolower(trim($validated['email'])),
            'class_id' => $newClassId,
        ]);

        if ($parent->queue) {
            $this->queueService->syncCardImage($parent->queue);
        }

        return back()->with('status', "Data wali murid \"{$parent->parent_name}\" berhasil diperbarui.");
    }

    public function destroy(ParentUser $parent): RedirectResponse
    {
        $name = $parent->parent_name;
        if ($parent->queue) {
            $this->queueService->deleteQueue($parent->queue);
        }
        $parent->delete();

        return back()->with('status', "Data wali murid \"{$name}\" berhasil dihapus.");
    }

    public function destroySelected(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'parent_ids' => ['required', 'array', 'min:1'],
            'parent_ids.*' => ['integer', 'exists:parents,id'],
        ], [
            'parent_ids.required' => 'Pilih minimal satu akun wali murid yang ingin dihapus.',
        ]);

        $parents = ParentUser::with('queue')->whereIn('id', $validated['parent_ids'])->get();
        $count = $parents->count();

        foreach ($parents as $parent) {
            if ($parent->queue) {
                $this->queueService->deleteQueue($parent->queue);
            }
            $parent->delete();
        }

        return back()->with('status', "{$count} akun wali murid terpilih berhasil dihapus.");
    }

    public function destroyAll(): RedirectResponse
    {
        $count = ParentUser::count();
        if ($count === 0) {
            return back()->with('status', 'Tidak ada data wali murid untuk dihapus.');
        }

        $this->queueService->deleteAllQueues();
        ParentUser::query()->delete();

        return back()->with('status', "Seluruh {$count} akun wali murid (beserta antrean terkait) berhasil dihapus.");
    }
}
