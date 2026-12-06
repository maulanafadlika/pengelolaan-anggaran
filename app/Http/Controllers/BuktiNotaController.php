<?php

namespace App\Http\Controllers;

use App\Models\BuktiNota;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BuktiNotaController extends Controller
{
    public function lihat(BuktiNota $buktiNota): StreamedResponse
    {
        Gate::authorize('view', $buktiNota->pengajuan);

        return Storage::disk('local')->response($buktiNota->path, $buktiNota->nama_asli);
    }
}
