<?php

namespace App\Models;

use App\Enums\StatusTahunAnggaran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class TahunAnggaran extends Model
{
    protected $table = 'tahun_anggaran';

    protected $fillable = [
        'tahun',
    ];

    protected function casts(): array
    {
        return [
            'status' => StatusTahunAnggaran::class,
            'ditetapkan_at' => 'datetime',
        ];
    }

    public function anggaranDivisi(): HasMany
    {
        return $this->hasMany(AnggaranDivisi::class);
    }

    public function ditetapkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditetapkan_oleh');
    }

    public function catatanRevisi(): MorphMany
    {
        return $this->morphMany(CatatanRevisi::class, 'subjek');
    }

    public function scopeBerstatus(Builder $query, StatusTahunAnggaran $status): Builder
    {
        return $query->where('status', $status);
    }
}
