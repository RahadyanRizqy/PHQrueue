<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Queue extends Model
{
    protected $table = 'queues';

    protected $fillable = [
        'parent_id',
        'class_id',
        'queue_number',
        'formatted_number',
        'ticket_image_path',
        'scanned_at',
    ];

    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
            'class_id' => 'integer',
            'queue_number' => 'integer',
            'scanned_at' => 'datetime',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(ParentUser::class, 'parent_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public static function formatNumber(int $number): string
    {
        return str_pad((string) $number, 2, '0', STR_PAD_LEFT);
    }
}
