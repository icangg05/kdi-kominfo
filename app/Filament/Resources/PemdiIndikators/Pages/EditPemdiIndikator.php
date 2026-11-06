<?php

namespace App\Filament\Resources\PemdiIndikators\Pages;

use App\Filament\Resources\PemdiIndikators\PemdiIndikatorResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditPemdiIndikator extends EditRecord
{
    protected static string $resource = PemdiIndikatorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('lihat')
                ->label('Lihat di situs')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (): string => url("/pemdi/{$this->getRecord()->slug}"), shouldOpenInNewTab: true),
            DeleteAction::make()
                ->modalDescription('Semua berkas pendukung indikator ini ikut terhapus. Tindakan ini tidak bisa dibatalkan.'),
        ];
    }
}
