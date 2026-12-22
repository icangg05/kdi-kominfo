<?php

namespace App\Filament\Resources\Opds\Schemas;

use App\Models\Opd;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class OpdForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nama')
                    ->label('Nama OPD')
                    ->placeholder('Contoh: Dinas Kesehatan')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                TextInput::make('kode')
                    ->label('Kode')
                    ->helperText(Opd::PANJANG_KODE . ' huruf atau angka; huruf besar dan kecil dibedakan. Diketik OPD saat mengunggah dan mengelola berkas; ganti bila bocor.')
                    ->default(fn (): string => Opd::kodeBaru())
                    ->required()
                    ->regex(Opd::POLA_KODE)
                    ->validationMessages(['regex' => 'Kode harus ' . Opd::PANJANG_KODE . ' huruf atau angka.'])
                    ->maxLength(Opd::PANJANG_KODE)
                    ->unique(ignoreRecord: true)
                    ->extraInputAttributes(['autocomplete' => 'off', 'spellcheck' => 'false'])
                    ->suffixAction(
                        Action::make('buatKode')
                            ->label('Generate kode')
                            ->icon(Heroicon::OutlinedArrowPath)
                            ->button()
                            ->action(fn (Set $set) => $set('kode', Opd::kodeBaru())),
                    ),
            ]);
    }
}
