<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;

/**
 * Menangkap kolom yang berubah pada sebuah model (data lama & data baru), untuk
 * disertakan sebagai properties audit log (FR-29, BR-17). Panggil setelah atribut
 * diisi tapi SEBELUM save(), supaya getOriginal() masih mengembalikan nilai lama.
 */
class AuditPerubahan
{
    /**
     * @param  array<int, string>  $kecualikan  Kolom yang tidak boleh ikut tercatat
     *                                          di audit log (mis. password).
     * @return array{old: array<string, mixed>, attributes: array<string, mixed>}
     */
    public static function dariDirty(Model $model, array $kecualikan = []): array
    {
        $dirty = $model->getDirty();
        unset($dirty['updated_at']);

        foreach ($kecualikan as $kolom) {
            unset($dirty[$kolom]);
        }

        $lama = [];
        foreach (array_keys($dirty) as $kolom) {
            $lama[$kolom] = $model->getOriginal($kolom);
        }

        return ['old' => $lama, 'attributes' => $dirty];
    }
}
