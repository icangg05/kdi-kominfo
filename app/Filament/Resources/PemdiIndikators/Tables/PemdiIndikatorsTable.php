<?php

namespace App\Filament\Resources\PemdiIndikators\Tables;

use App\Models\PemdiAspek;
use App\Models\PemdiIndikator;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;

class PemdiIndikatorsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nomor')->label('No.')->sortable(),
                TextColumn::make('nama')
                    ->label('Nama indikator')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('bobot')
                    ->formatStateUsing(fn ($state): string => PemdiIndikator::persen($state))
                    ->sortable(),
                TextColumn::make('berkas_count')
                    ->label('Berkas')
                    ->counts('berkas')
                    ->badge()
                    ->color(fn (int $state): string => $state ? 'primary' : 'gray'),
                TextColumn::make('updated_at')->label('Diubah')->since()->sortable(),
            ])
            // Dikelompokkan per aspek seperti tabel penilaian; urutan kelompok mengikuti nomor aspek.
            ->groups([
                Group::make('pemdi_aspek_id')
                    ->label('Aspek')
                    ->getTitleFromRecordUsing(fn (PemdiIndikator $record): string => "{$record->aspek->nomor}. {$record->aspek->nama}")
                    ->orderQueryUsing(fn ($query, string $direction) => $query->orderBy(
                        PemdiAspek::select('nomor')->whereColumn('pemdi_aspek.id', 'pemdi_indikator.pemdi_aspek_id'),
                        $direction,
                    ))
                    ->collapsible(),
            ])
            ->defaultGroup('pemdi_aspek_id')
            ->groupingSettingsHidden()
            ->modifyQueryUsing(fn ($query) => $query->with('aspek'))
            ->defaultSort('nomor')
            ->paginated(false)
            ->recordActions([
                EditAction::make()->label('Kelola berkas'),
            ]);
    }
}
