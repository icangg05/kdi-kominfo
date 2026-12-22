<?php

namespace App\Filament\Resources\Opds\Tables;

use App\Models\Opd;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OpdsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('no')->label('No')->rowIndex(),
                TextColumn::make('nama')->label('Nama OPD')->searchable()->sortable()->wrap(),
                // Ikon + kodenya satu tombol salin: kolom Filament tidak bisa memuat tombol terpisah di dalam selnya.
                TextColumn::make('kode')
                    ->searchable()
                    ->fontFamily(FontFamily::Mono)
                    ->icon(Heroicon::OutlinedClipboardDocument)
                    ->iconPosition(IconPosition::After)
                    ->iconColor('primary')
                    ->copyable()
                    ->copyMessage('Kode disalin'),
                TextColumn::make('berkas_count')
                    ->label('Berkas')
                    ->counts('berkas')
                    ->badge()
                    ->color(fn (int $state): string => $state ? 'primary' : 'gray')
                    ->sortable(),
            ])
            ->defaultSort('nama')
            ->recordActions([
                EditAction::make(),
                // OPD yang sudah mengirim berkas tidak bisa dihapus: berkasnya akan kehilangan nama pengirim, termasuk
                // yang di tempat sampah dan masih bisa dipulihkan.
                DeleteAction::make()->hidden(fn (Opd $record): bool => $record->berkas()->withTrashed()->exists()),
            ]);
    }
}
