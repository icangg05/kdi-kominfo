<?php

namespace App\Filament\Resources\PemdiAspeks\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PemdiAspekForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nomor')
                    ->label('No.')
                    ->helperText('Urutan aspek di tabel penilaian.')
                    ->integer()
                    ->minValue(1)
                    ->maxValue(255)
                    ->required()
                    ->unique(ignoreRecord: true),
                TextInput::make('nama')
                    ->label('Nama aspek')
                    ->placeholder('Contoh: Tata Kelola dan Manajemen')
                    ->required()
                    ->maxLength(255),
            ]);
    }
}
