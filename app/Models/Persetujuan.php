<?php

namespace App\Models;

use App\Enums\KeputusanPersetujuan;
use App\Enums\TahapPersetujuan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Persetujuan extends Model
{
    protected $table = 'persetujuan';

    protected $fillable = [
        'pengajuan_id',
        'user_id',
        'tahap',
        'keputusan',
        'alasan',
    ];

    protected function casts(): array
    {
        return [
            'tahap' => TahapPersetujuan::class,
            'keputusan' => KeputusanPersetujuan::class,
        ];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
