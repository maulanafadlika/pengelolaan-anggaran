<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KategoriPos extends Model
{
    protected $table = 'kategori_pos';

    protected $fillable = [
        'kode',
        'nama',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
