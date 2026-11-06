<?php

namespace App\Filament\Resources\PemdiIndikators\Pages;

use App\Filament\Resources\PemdiIndikators\PemdiIndikatorResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePemdiIndikator extends CreateRecord
{
    protected static string $resource = PemdiIndikatorResource::class;

    // Berkas baru bisa diunggah sesudah indikatornya tersimpan, jadi langsung ke halaman ubah.
    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
