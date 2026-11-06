<?php

namespace App\Filament\Resources\PemdiAspeks\Tables;

use App\Models\PemdiAspek;
use App\Models\PemdiIndikator;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PemdiAspeksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nomor')->label('No.')->sortable(),
                TextColumn::make('nama')->label('Nama aspek')->searchable(),
                TextColumn::make('indikator_count')->label('Indikator')->counts('indikator')->badge(),
                TextColumn::make('indikator_sum_bobot')
                    ->label('Bobot')
                    ->sum('indikator', 'bobot')
                    ->formatStateUsing(fn ($state): string => PemdiIndikator::persen($state)),
            ])
            ->defaultSort('nomor')
            ->recordActions([
                EditAction::make(),
                // Aspek yang masih memuat indikator tidak bisa dihapus: cascade di basis data akan ikut menghapus
                // indikatornya tanpa event model, sehingga berkasnya tertinggal di disk.
                DeleteAction::make()->hidden(fn (PemdiAspek $record): bool => $record->indikator()->exists()),
            ]);
    }
}
