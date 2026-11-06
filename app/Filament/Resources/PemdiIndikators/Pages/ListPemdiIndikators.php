<?php

namespace App\Filament\Resources\PemdiIndikators\Pages;

use App\Filament\Resources\PemdiIndikators\PemdiIndikatorResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPemdiIndikators extends ListRecords
{
    protected static string $resource = PemdiIndikatorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
