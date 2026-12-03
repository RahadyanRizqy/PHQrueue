<?php

namespace App\Services;

use App\Models\ParentUser;
use App\Models\Queue;
use App\Models\SchoolClass;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class QueueService
{
    public const WRONG_CLASS_MESSAGE = 'Salah kelas — silakan scan QR code kelas yang sesuai';

    public function __construct(
        protected QueueCardGenerator $cardGenerator,
    ) {}

    /**
     * Validasi class_code ke tabel classes dan cocokkan class.id dengan parent.class_id.
     * Jika sesuai, terbitkan nomor antrean 2 digit secara aman (DB::transaction + lockForUpdate)
     * atau kembalikan antrean yang sudah ada bila wali murid sudah pernah scan.
     */
    public function scanAndIssue(ParentUser $parent, string $rawClassCode): Queue
    {
        $classCode = trim($rawClassCode);

        $schoolClass = SchoolClass::where('class_code', $classCode)->first();

        // Aturan kritis: wajib bandingkan class.id dengan auth()->user()->class_id
        if (! $schoolClass || (int) $schoolClass->id !== (int) $parent->class_id) {
            throw ValidationException::withMessages([
                'class_code' => self::WRONG_CLASS_MESSAGE,
            ]);
        }

        return DB::transaction(function () use ($parent, $schoolClass): Queue {
            // Lock baris kelas untuk mencegah race condition saat scan bersamaan
            SchoolClass::whereKey($schoolClass->id)->lockForUpdate()->first();

            // Jika wali murid sudah memiliki antrean, kembalikan antrean yang sudah ada
            $existing = Queue::where('parent_id', $parent->id)->lockForUpdate()->first();
            if ($existing) {
                $existing->load(['parent', 'schoolClass']);
                if (! $existing->ticket_image_path || ! Storage::disk('public')->exists($existing->ticket_image_path)) {
                    $existing->ticket_image_path = $this->cardGenerator->generate($existing);
                    $existing->save();
                }

                return $existing;
            }

            // Hitung nomor berikutnya di kelas yang sama secara aman dengan lockForUpdate
            $maxNumber = Queue::where('class_id', $schoolClass->id)
                ->lockForUpdate()
                ->max('queue_number');

            $nextNumber = ($maxNumber ? (int) $maxNumber : 0) + 1;
            $formatted = Queue::formatNumber($nextNumber);

            $queue = Queue::create([
                'parent_id' => $parent->id,
                'class_id' => $schoolClass->id,
                'queue_number' => $nextNumber,
                'formatted_number' => $formatted,
                'scanned_at' => now(),
            ]);

            $queue->load(['parent', 'schoolClass']);
            $queue->ticket_image_path = $this->cardGenerator->generate($queue);
            $queue->save();

            return $queue;
        });
    }

    /**
     * Modifikasi nomor antrean oleh Admin dengan cek anti-duplikat per kelas
     * serta sinkronisasi ulang gambar PNG Queue Card.
     */
    public function updateQueueNumber(Queue $queue, int $newNumber): Queue
    {
        if ($newNumber < 1) {
            throw ValidationException::withMessages([
                'queue_number' => 'Nomor antrean harus minimal 1.',
            ]);
        }

        return DB::transaction(function () use ($queue, $newNumber): Queue {
            SchoolClass::whereKey($queue->class_id)->lockForUpdate()->first();

            $lockedQueue = Queue::with(['parent', 'schoolClass'])
                ->whereKey($queue->id)
                ->lockForUpdate()
                ->firstOrFail();

            $formatted = Queue::formatNumber($newNumber);

            $duplicateExists = Queue::where('class_id', $lockedQueue->class_id)
                ->where('queue_number', $newNumber)
                ->whereKeyNot($lockedQueue->id)
                ->lockForUpdate()
                ->exists();

            if ($duplicateExists) {
                throw ValidationException::withMessages([
                    'queue_number' => "Nomor antrean {$formatted} sudah digunakan pada kelas {$lockedQueue->schoolClass->class_name}.",
                ]);
            }

            $oldPath = $lockedQueue->ticket_image_path;

            $lockedQueue->queue_number = $newNumber;
            $lockedQueue->formatted_number = $formatted;
            $lockedQueue->ticket_image_path = $this->cardGenerator->generate($lockedQueue, $oldPath);
            $lockedQueue->save();

            return $lockedQueue;
        });
    }

    /**
     * Sinkronisasi ulang gambar PNG Queue Card (misal setelah admin mengubah nama wali/siswa).
     */
    public function syncCardImage(Queue $queue): Queue
    {
        $queue->load(['parent', 'schoolClass']);
        $oldPath = $queue->ticket_image_path;
        $queue->ticket_image_path = $this->cardGenerator->generate($queue, $oldPath);
        $queue->save();

        return $queue;
    }

    /**
     * Admin menambahkan antrean secara manual untuk wali murid terdaftar.
     * Jika $customNumber null, otomatis mengambil nomor berikutnya (2 digit) pada kelas wali murid.
     * Jika $customNumber diisi, dicek anti-duplikat pada kelas yang sama.
     */
    public function createManualQueue(ParentUser $parent, ?int $customNumber = null): Queue
    {
        if ($customNumber !== null && $customNumber < 1) {
            throw ValidationException::withMessages([
                'queue_number' => 'Nomor antrean harus minimal 1.',
            ]);
        }

        return DB::transaction(function () use ($parent, $customNumber): Queue {
            $schoolClass = SchoolClass::whereKey($parent->class_id)->lockForUpdate()->firstOrFail();

            $existing = Queue::where('parent_id', $parent->id)->lockForUpdate()->first();
            if ($existing) {
                throw ValidationException::withMessages([
                    'parent_id' => "Wali murid {$parent->parent_name} sudah memiliki nomor antrean ({$existing->formatted_number}).",
                ]);
            }

            if ($customNumber !== null) {
                $duplicate = Queue::where('class_id', $schoolClass->id)
                    ->where('queue_number', $customNumber)
                    ->lockForUpdate()
                    ->exists();

                if ($duplicate) {
                    $formatted = Queue::formatNumber($customNumber);
                    throw ValidationException::withMessages([
                        'queue_number' => "Nomor antrean {$formatted} sudah digunakan pada kelas {$schoolClass->class_name}.",
                    ]);
                }

                $nextNumber = $customNumber;
            } else {
                $maxNumber = Queue::where('class_id', $schoolClass->id)
                    ->lockForUpdate()
                    ->max('queue_number');

                $nextNumber = ($maxNumber ? (int) $maxNumber : 0) + 1;
            }

            $formatted = Queue::formatNumber($nextNumber);

            $queue = Queue::create([
                'parent_id' => $parent->id,
                'class_id' => $schoolClass->id,
                'queue_number' => $nextNumber,
                'formatted_number' => $formatted,
                'scanned_at' => now(),
            ]);

            $queue->load(['parent', 'schoolClass']);
            $queue->ticket_image_path = $this->cardGenerator->generate($queue);
            $queue->save();

            return $queue;
        });
    }

    public function deleteQueue(Queue $queue): void
    {
        $this->cardGenerator->delete($queue->ticket_image_path);
        $queue->delete();
    }

    public function deleteAllQueues(?int $classId = null): int
    {
        $query = Queue::query()->when($classId, fn ($q) => $q->where('class_id', $classId));
        $queues = $query->get();

        foreach ($queues as $queue) {
            $this->cardGenerator->delete($queue->ticket_image_path);
        }

        return (int) Queue::query()
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->delete();
    }
}
