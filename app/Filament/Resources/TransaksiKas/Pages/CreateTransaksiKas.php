<?php

namespace App\Filament\Resources\TransaksiKas\Pages;

use App\Actions\Kas\CatatKasKeluar;
use App\Actions\Kas\CatatKasMasuk;
use App\Enums\JenisKas;
use App\Filament\Resources\TransaksiKas\TransaksiKasResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTransaksiKas extends CreateRecord
{
    protected static string $resource = TransaksiKasResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return JenisKas::from($data['jenis']) === JenisKas::Masuk
            ? (new CatatKasMasuk)->handle(auth()->user(), $data)
            : (new CatatKasKeluar)->handle(auth()->user(), $data);
    }
}
