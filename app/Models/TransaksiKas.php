<?php

namespace App\Models;

use App\Enums\JenisKas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransaksiKas extends Model
{
    protected $table = 'transaksi_kas';

    protected $fillable = [
        'pos_anggaran_id',
        'pengajuan_id',
        'nominal',
        'tanggal',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'jenis' => JenisKas::class,
            'tanggal' => 'date',
        ];
    }

    public function posAnggaran(): BelongsTo
    {
        return $this->belongsTo(PosAnggaran::class);
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class);
    }

    public function dicatatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    public function pembalikDari(): BelongsTo
    {
        return $this->belongsTo(TransaksiKas::class, 'pembalik_dari_id');
    }
}
