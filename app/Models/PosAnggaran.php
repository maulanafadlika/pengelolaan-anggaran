<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PosAnggaran extends Model
{
    protected $table = 'pos_anggaran';

    protected $fillable = [
        'anggaran_divisi_id',
        'kategori_pos_id',
        'uraian',
        'nominal',
    ];

    public function anggaranDivisi(): BelongsTo
    {
        return $this->belongsTo(AnggaranDivisi::class);
    }

    public function kategoriPos(): BelongsTo
    {
        return $this->belongsTo(KategoriPos::class);
    }

    public function sisa(): int
    {
        return $this->nominal - $this->realisasi;
    }
}
