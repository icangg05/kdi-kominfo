<?php

namespace App\Filament\Resources\PemdiAspeks\Pages;

use App\Filament\Resources\PemdiAspeks\PemdiAspekResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPemdiAspeks extends ListRecords
{
    protected static string $resource = PemdiAspekResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
