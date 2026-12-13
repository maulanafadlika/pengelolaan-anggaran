<?php

namespace App\Services;

use App\Enums\JenisKas;
use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use App\Enums\StatusRab;
use App\Enums\StatusTahunAnggaran;
use App\Models\Activity;
use App\Models\AnggaranDivisi;
use App\Models\Pengajuan;
use App\Models\TahunAnggaran;
use App\Models\TransaksiKas;
use Illuminate\Support\Carbon;

/**
 * Format tampilan "data lama vs data baru" untuk detail Audit Log (FR-29, BR-17).
 * Properti `old`/`attributes` diisi Action lewat App\Services\AuditPerubahan.
 */
class FormatPerubahanAudit
{
    protected const KOLOM_TERSEMBUNYI = ['password', 'remember_token', 'updated_at'];

    protected const KOLOM_RUPIAH = ['nominal', 'realisasi'];

    protected const KOLOM_TANGGAL = ['tanggal', 'tanggal_transaksi', 'ditetapkan_at'];

    protected const ENUM_PER_TABEL_KOLOM = [
        Pengajuan::class => ['status' => StatusPengajuan::class, 'jenis' => JenisPengajuan::class],
        AnggaranDivisi::class => ['status' => StatusRab::class],
        TahunAnggaran::class => ['status' => StatusTahunAnggaran::class],
        TransaksiKas::class => ['jenis' => JenisKas::class],
    ];

    /** @return array<int, array{kolom: string, lama: string, baru: string}> */
    public static function perubahan(Activity $activity): array
    {
        $subjectType = $activity->subject_type;
        $lama = (array) ($activity->properties['old'] ?? []);
        $baru = (array) ($activity->properties['attributes'] ?? []);

        $hasil = [];
        foreach (array_unique([...array_keys($lama), ...array_keys($baru)]) as $kolom) {
            if (in_array($kolom, self::KOLOM_TERSEMBUNYI, true)) {
                continue;
            }

            $hasil[] = [
                'kolom' => self::labelKolom($kolom),
                'lama' => self::formatNilai($subjectType, $kolom, $lama[$kolom] ?? null),
                'baru' => self::formatNilai($subjectType, $kolom, $baru[$kolom] ?? null),
            ];
        }

        return $hasil;
    }

    /** @return array<string, mixed> properti tambahan di luar old/attributes (mis. alasan, catatan) */
    public static function propertiTambahan(Activity $activity): array
    {
        return collect($activity->properties ?? [])
            ->except(['old', 'attributes'])
            ->toArray();
    }

    protected static function formatNilai(?string $subjectType, string $kolom, mixed $nilai): string
    {
        if ($nilai === null || $nilai === '') {
            return '–';
        }

        if (in_array($kolom, self::KOLOM_RUPIAH, true)) {
            return Rupiah::format((int) $nilai);
        }

        if (in_array($kolom, self::KOLOM_TANGGAL, true)) {
            return Carbon::parse($nilai)->translatedFormat('d M Y');
        }

        $enumClass = self::ENUM_PER_TABEL_KOLOM[$subjectType][$kolom] ?? null;
        if ($enumClass) {
            return $enumClass::tryFrom((string) $nilai)?->getLabel() ?? (string) $nilai;
        }

        return (string) $nilai;
    }

    protected static function labelKolom(string $kolom): string
    {
        return match ($kolom) {
            'status' => 'Status',
            'jenis' => 'Jenis',
            'nominal' => 'Nominal',
            'realisasi' => 'Realisasi',
            'keterangan' => 'Keterangan',
            'uraian' => 'Uraian',
            'nomor' => 'Nomor',
            'tanggal' => 'Tanggal',
            'tanggal_transaksi' => 'Tanggal Transaksi',
            'ditetapkan_at' => 'Ditetapkan Pada',
            'ditetapkan_oleh' => 'Ditetapkan Oleh',
            'user_id' => 'Pengguna',
            'divisi_id' => 'Divisi',
            'pos_anggaran_id' => 'Pos Anggaran',
            'dicatat_oleh' => 'Dicatat Oleh',
            'pembalik_dari_id' => 'Koreksi Dari',
            default => ucfirst(str_replace('_', ' ', $kolom)),
        };
    }
}
