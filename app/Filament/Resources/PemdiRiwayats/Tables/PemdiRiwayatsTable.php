<?php

namespace App\Filament\Resources\PemdiRiwayats\Tables;

use App\Models\PemdiRiwayat;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PemdiRiwayatsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('no')->label('No')->rowIndex(),
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H.i')->sortable(),
                TextColumn::make('opd_nama')->label('OPD')->searchable()->wrap(),
                TextColumn::make('aksi')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => PemdiRiwayat::AKSI[$state] ?? $state)
                    ->color(fn (string $state): string => $state === 'ubah_judul' ? 'gray' : 'danger'),
                TextColumn::make('judul')
                    ->label('Berkas')
                    ->searchable()
                    ->wrap()
                    ->description(fn (PemdiRiwayat $record): ?string => $record->rincian),
                TextColumn::make('ip')->label('IP')->searchable()->fontFamily(FontFamily::Mono),
            ])
            ->filters([
                SelectFilter::make('aksi')->options(PemdiRiwayat::AKSI),
                SelectFilter::make('opd_id')->label('OPD')->relationship('opd', 'nama')->searchable()->preload(),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with('berkas'))
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                // Hanya untuk aksi yang membuang berkas, selama masih di tempat sampah; sesudah itu `berkas` sudah hilang.
                Action::make('pulihkan')
                    ->label('Pulihkan')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->requiresConfirmation()
                    ->modalHeading('Pulihkan berkas?')
                    ->modalDescription('Berkas tampil lagi di halaman indikatornya. Bila berkas ini sudah diganti, berkas penggantinya tetap ada.')
                    ->visible(fn (PemdiRiwayat $record): bool => $record->aksi !== 'ubah_judul' && (bool) $record->berkas?->trashed())
                    ->action(function (PemdiRiwayat $record): void {
                        $record->berkas->restore();

                        Notification::make()->title('Berkas dipulihkan')->success()->send();
                    }),
            ]);
    }
}
