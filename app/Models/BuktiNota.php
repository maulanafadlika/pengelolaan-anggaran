<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuktiNota extends Model
{
    protected $table = 'bukti_nota';

    protected $fillable = [
        'pengajuan_id',
        'path',
        'nama_asli',
        'mime',
        'ukuran',
    ];

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class);
    }
}
