<?php

namespace App\Models;

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pengajuan extends Model
{
    protected $table = 'pengajuan';

    protected $fillable = [
        'user_id',
        'divisi_id',
        'pos_anggaran_id',
        'jenis',
        'nominal',
        'tanggal_transaksi',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'jenis' => JenisPengajuan::class,
            'status' => StatusPengajuan::class,
            'tanggal_transaksi' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function divisi(): BelongsTo
    {
        return $this->belongsTo(Divisi::class);
    }

    public function posAnggaran(): BelongsTo
    {
        return $this->belongsTo(PosAnggaran::class);
    }

    public function buktiNota(): HasMany
    {
        return $this->hasMany(BuktiNota::class);
    }

    public function persetujuan(): HasMany
    {
        return $this->hasMany(Persetujuan::class);
    }

    public function transaksiKas(): HasOne
    {
        return $this->hasOne(TransaksiKas::class);
    }

    public function scopeUntukPengguna(Builder $query, User $pengguna): Builder
    {
        if ($pengguna->hasRole(['cfo', 'ceo'])) {
            return $query;
        }

        if ($pengguna->hasRole('kepala_divisi')) {
            return $query->where('divisi_id', $pengguna->divisi_id);
        }

        return $query->where('user_id', $pengguna->id);
    }
}
