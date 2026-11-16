<?php

namespace App\Models;

use App\Enums\StatusRab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class AnggaranDivisi extends Model
{
    protected $table = 'anggaran_divisi';

    protected $fillable = [
        'tahun_anggaran_id',
        'divisi_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => StatusRab::class,
        ];
    }

    public function tahunAnggaran(): BelongsTo
    {
        return $this->belongsTo(TahunAnggaran::class);
    }

    public function divisi(): BelongsTo
    {
        return $this->belongsTo(Divisi::class);
    }

    public function posAnggaran(): HasMany
    {
        return $this->hasMany(PosAnggaran::class);
    }

    public function catatanRevisi(): MorphMany
    {
        return $this->morphMany(CatatanRevisi::class, 'subjek');
    }

    public function scopeUntukPengguna(Builder $query, User $pengguna): Builder
    {
        if ($pengguna->hasRole(['cfo', 'ceo', 'admin_it'])) {
            return $query;
        }

        return $query->where('divisi_id', $pengguna->divisi_id);
    }
}
