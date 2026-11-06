<?php

namespace App\Filament\Resources\PemdiIndikators\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class PemdiIndikatorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('pemdi_aspek_id')
                    ->label('Aspek penilaian')
                    ->relationship('aspek', 'nama', fn (Builder $query) => $query->orderBy('nomor'))
                    ->getOptionLabelFromRecordUsing(fn ($record): string => "{$record->nomor}. {$record->nama}")
                    ->preload()
                    ->required(),
                TextInput::make('nomor')
                    ->label('No. indikator')
                    ->helperText('Berurutan lintas aspek, 1 sampai 20 pada tabel penilaian.')
                    ->integer()
                    ->minValue(1)
                    ->maxValue(255)
                    ->required()
                    ->unique(ignoreRecord: true),
                TextInput::make('nama')
                    ->label('Nama indikator')
                    ->placeholder('Contoh: Tingkat Kematangan Tata Kelola Pemerintah Digital')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                TextInput::make('bobot')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(100)
                    ->step(0.01)
                    ->suffix('%')
                    ->required(),
                Textarea::make('keterangan')
                    ->placeholder('Opsional, mis. bukti apa saja yang dilampirkan untuk indikator ini')
                    ->helperText('Tampil di atas daftar berkas pada halaman indikator.')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }
}
