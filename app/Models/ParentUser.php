<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class ParentUser extends Authenticatable
{
    use Notifiable;

    protected $table = 'parents';

    protected $fillable = [
        'parent_name',
        'child_name',
        'phone_num',
        'email',
        'password',
        'class_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'class_id' => 'integer',
            'password' => 'hashed',
        ];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function queue(): HasOne
    {
        return $this->hasOne(Queue::class, 'parent_id');
    }
}
