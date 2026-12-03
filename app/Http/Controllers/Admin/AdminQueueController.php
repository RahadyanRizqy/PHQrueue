<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ParentUser;
use App\Models\Queue;
use App\Models\SchoolClass;
use App\Services\QueueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminQueueController extends Controller
{
    public function __construct(
        protected QueueService $queueService,
    ) {}

    public function index(Request $request): View
    {
        $classId = $request->query('class_id');
        $search = trim((string) $request->query('q', ''));

        $queues = Queue::query()
            ->with(['parent', 'schoolClass'])
            ->when($classId, fn ($query) => $query->where('class_id', (int) $classId))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('formatted_number', 'like', "%{$search}%")
                        ->orWhereHas('parent', function ($parentQuery) use ($search) {
                            $parentQuery->where('parent_name', 'like', "%{$search}%")
                                ->orWhere('child_name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->orderBy('class_id')
            ->orderBy('queue_number')
            ->paginate(25)
            ->withQueryString();

        $classes = SchoolClass::withCount('queues')
            ->orderBy('class_name')
            ->get();

        $availableParents = ParentUser::with('schoolClass')
            ->doesntHave('queue')
            ->when($classId, fn ($query) => $query->where('class_id', (int) $classId))
            ->orderBy('class_id')
            ->orderBy('parent_name')
            ->get();

        $totalQueuesCount = Queue::query()
            ->when($classId, fn ($query) => $query->where('class_id', (int) $classId))
            ->count();

        return view('admin.queues.index', compact(
            'queues',
            'classes',
            'classId',
            'search',
            'availableParents',
            'totalQueuesCount'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'parent_id' => ['required', 'integer', 'exists:parents,id'],
            'queue_number' => ['nullable', 'integer', 'min:1', 'max:9999'],
        ], [
            'parent_id.required' => 'Wali murid wajib dipilih.',
            'parent_id.exists' => 'Data wali murid tidak ditemukan.',
            'queue_number.integer' => 'Nomor antrean harus berupa angka bulat.',
            'queue_number.min' => 'Nomor antrean minimal 1.',
        ]);

        $parent = ParentUser::findOrFail($validated['parent_id']);
        $customNumber = isset($validated['queue_number']) && $validated['queue_number'] !== ''
            ? (int) $validated['queue_number']
            : null;

        $queue = $this->queueService->createManualQueue($parent, $customNumber);

        return back()->with('status', sprintf(
            'Antrean #%s untuk %s (Siswa: %s — Kelas %s) berhasil ditambahkan dan PNG Queue Card telah dibuat.',
            $queue->formatted_number,
            $queue->parent->parent_name,
            $queue->parent->child_name,
            $queue->schoolClass->class_name
        ));
    }

    public function update(Request $request, Queue $queue): RedirectResponse
    {
        $validated = $request->validate([
            'queue_number' => ['required', 'integer', 'min:1', 'max:9999'],
        ], [
            'queue_number.required' => 'Nomor antrean wajib diisi.',
            'queue_number.integer' => 'Nomor antrean harus berupa angka bulat.',
            'queue_number.min' => 'Nomor antrean minimal 1.',
        ]);

        $updated = $this->queueService->updateQueueNumber($queue, (int) $validated['queue_number']);

        return back()->with('status', sprintf(
            'Nomor antrean %s (Kelas %s) berhasil diubah menjadi %s dan gambar PNG Queue Card telah disinkronisasi ulang.',
            $updated->parent->parent_name,
            $updated->schoolClass->class_name,
            $updated->formatted_number
        ));
    }

    public function destroy(Queue $queue): RedirectResponse
    {
        $queue->load(['parent', 'schoolClass']);
        $info = sprintf(
            'Antrean #%s (%s - Kelas %s)',
            $queue->formatted_number,
            $queue->parent->parent_name ?? '-',
            $queue->schoolClass->class_name ?? '-'
        );

        $this->queueService->deleteQueue($queue);

        return back()->with('status', "{$info} berhasil dihapus.");
    }

    public function destroyAll(Request $request): RedirectResponse
    {
        $classId = $request->filled('class_id') ? (int) $request->input('class_id') : null;
        $deleted = $this->queueService->deleteAllQueues($classId);

        if ($deleted === 0) {
            return back()->with('status', 'Tidak ada data antrean untuk dihapus.');
        }

        if ($classId) {
            $className = SchoolClass::find($classId)?->class_name ?? '-';

            return back()->with('status', "Seluruh {$deleted} antrean pada Kelas {$className} berhasil dihapus.");
        }

        return back()->with('status', "Seluruh {$deleted} data antrean berhasil dihapus.");
    }

    public function image(Queue $queue): StreamedResponse
    {
        if (! $queue->ticket_image_path || ! Storage::disk('public')->exists($queue->ticket_image_path)) {
            $queue = $this->queueService->syncCardImage($queue);
        }

        return Storage::disk('public')->response(
            $queue->ticket_image_path,
            null,
            [
                'Content-Type' => 'image/png',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
            ]
        );
    }

    public function download(Queue $queue): StreamedResponse
    {
        $queue->loadMissing(['schoolClass']);
        if (! $queue->ticket_image_path || ! Storage::disk('public')->exists($queue->ticket_image_path)) {
            $queue = $this->queueService->syncCardImage($queue);
        }

        $className = preg_replace('/[^A-Za-z0-9]/', '', $queue->schoolClass->class_name ?? 'CLASS');
        $fileName = sprintf('Queue-Card-%s-%s.png', $className, $queue->formatted_number);

        return Storage::disk('public')->download(
            $queue->ticket_image_path,
            $fileName,
            ['Content-Type' => 'image/png']
        );
    }
}
