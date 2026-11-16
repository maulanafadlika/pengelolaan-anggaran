<?php

namespace App\Filament\Resources\Pengajuans\Pages;

use App\Actions\Pengajuan\AjukanPengajuan;
use App\Filament\Resources\Pengajuans\PengajuanResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePengajuan extends CreateRecord
{
    protected static string $resource = PengajuanResource::class;

    public array $buktiNotaMeta = [];

    protected function handleRecordCreation(array $data): Model
    {
        $paths = $data['bukti_nota_paths'] ?? [];

        $buktiNota = collect($paths)
            ->map(fn (string $path) => array_merge(['path' => $path], $this->buktiNotaMeta[$path] ?? []))
            ->toArray();

        return (new AjukanPengajuan)->handle(auth()->user(), $data, $buktiNota);
    }
}
