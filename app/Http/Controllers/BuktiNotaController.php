<?php

namespace App\Http\Controllers;

use App\Models\BuktiNota;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class BuktiNotaController extends Controller
{
    public function unduh(BuktiNota $buktiNota): Response
    {
        Gate::authorize('view', $buktiNota->pengajuan);

        return Storage::disk('local')->download($buktiNota->path, $buktiNota->nama_asli);
    }
}
