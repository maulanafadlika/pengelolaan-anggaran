<?php

namespace App\Services;

use App\Models\Penomoran as PenomoranModel;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

class Penomoran
{
    public function berikutnya(string $prefix): string
    {
        $periode = Date::now()->format('Ym');

        return DB::transaction(function () use ($prefix, $periode) {
            $penomoran = PenomoranModel::lockForUpdate()
                ->firstOrCreate(
                    ['prefix' => $prefix, 'periode' => $periode],
                    ['nomor_terakhir' => 0],
                );

            $penomoran->nomor_terakhir++;
            $penomoran->save();

            return sprintf('%s-%s-%04d', $prefix, $periode, $penomoran->nomor_terakhir);
        });
    }
}
