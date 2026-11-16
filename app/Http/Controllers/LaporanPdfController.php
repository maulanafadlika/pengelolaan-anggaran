<?php

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Models\PosAnggaran;
use App\Models\TahunAnggaran;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class LaporanPdfController extends Controller
{
    public function unduh(Request $request)
    {
        abort_unless($request->user()->hasRole([Peran::Cfo->value, Peran::Ceo->value]), 403);

        $posAnggaran = PosAnggaran::query()
            ->with(['kategoriPos', 'anggaranDivisi.divisi', 'anggaranDivisi.tahunAnggaran'])
            ->when($request->integer('tahun_anggaran_id'), fn ($q) => $q->whereHas(
                'anggaranDivisi',
                fn ($q2) => $q2->where('tahun_anggaran_id', $request->integer('tahun_anggaran_id'))
            ))
            ->when($request->integer('divisi_id'), fn ($q) => $q->whereHas(
                'anggaranDivisi',
                fn ($q2) => $q2->where('divisi_id', $request->integer('divisi_id'))
            ))
            ->get();

        $tahunAnggaran = $request->integer('tahun_anggaran_id')
            ? TahunAnggaran::find($request->integer('tahun_anggaran_id'))
            : null;

        $pdf = Pdf::loadView('laporan.realisasi-pdf', [
            'posAnggaran' => $posAnggaran,
            'tahunAnggaran' => $tahunAnggaran,
        ]);

        return $pdf->download('laporan-realisasi.pdf');
    }
}
