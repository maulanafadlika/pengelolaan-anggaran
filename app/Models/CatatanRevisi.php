<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class CatatanRevisi extends Model
{
    protected $table = 'catatan_revisi';

    protected $fillable = [
        'subjek_id',
        'subjek_type',
        'user_id',
        'aksi',
        'catatan',
    ];

    public function subjek(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
