<?php

namespace App\Http\Controllers;

use App\Models\ParentUser;
use App\Services\QueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ParentQueueController extends Controller
{
    public function __construct(
        protected QueueService $queueService,
    ) {}

    public function dashboard(): View
    {
        /** @var ParentUser $parent */
        $parent = Auth::guard('parent')->user();
        $parent->load(['schoolClass', 'queue.schoolClass', 'queue.parent']);

        return view('parent.dashboard', [
            'parent' => $parent,
            'queue' => $parent->queue,
        ]);
    }

    public function scan(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'class_code' => ['required', 'string', 'max:100'],
        ], [
            'class_code.required' => 'Kode kelas (QR Code) wajib diisi atau dipindai.',
        ]);

        /** @var ParentUser $parent */
        $parent = Auth::guard('parent')->user();

        $queue = $this->queueService->scanAndIssue($parent, $validated['class_code']);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Nomor antrean berhasil diterbitkan.',
                'queue' => [
                    'id' => $queue->id,
                    'formatted_number' => $queue->formatted_number,
                    'class_name' => $queue->schoolClass->class_name,
                    'parent_name' => $queue->parent->parent_name,
                    'child_name' => $queue->parent->child_name,
                    'download_url' => route('parent.queue.download'),
                    'image_url' => route('parent.queue.image', ['v' => $queue->updated_at?->timestamp]),
                ],
                'redirect' => route('parent.dashboard'),
            ]);
        }

        return redirect()
            ->route('parent.dashboard')
            ->with('queue_issued', true);
    }

    public function ticketImage(): StreamedResponse
    {
        /** @var ParentUser $parent */
        $parent = Auth::guard('parent')->user();
        $queue = $parent->queue()->with(['parent', 'schoolClass'])->firstOrFail();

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

    public function download(): StreamedResponse
    {
        /** @var ParentUser $parent */
        $parent = Auth::guard('parent')->user();
        $queue = $parent->queue()->with(['parent', 'schoolClass'])->firstOrFail();

        if (! $queue->ticket_image_path || ! Storage::disk('public')->exists($queue->ticket_image_path)) {
            $queue = $this->queueService->syncCardImage($queue);
        }

        $className = preg_replace('/[^A-Za-z0-9]/', '', $queue->schoolClass->class_name ?? 'CLASS');
        $downloadName = sprintf('Queue-Card-%s-%s.png', $className, $queue->formatted_number);

        return Storage::disk('public')->download(
            $queue->ticket_image_path,
            $downloadName,
            ['Content-Type' => 'image/png']
        );
    }
}
