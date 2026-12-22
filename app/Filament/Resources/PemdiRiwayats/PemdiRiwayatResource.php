<?php

namespace App\Filament\Resources\PemdiRiwayats;

use App\Filament\Resources\PemdiRiwayats\Pages\ListPemdiRiwayats;
use App\Filament\Resources\PemdiRiwayats\Tables\PemdiRiwayatsTable;
use App\Models\PemdiRiwayat;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/** Perubahan yang dilakukan OPD di /pemdi/kelola. Hanya bisa dibaca; berkas yang terhapus bisa dipulihkan dari sini. */
class PemdiRiwayatResource extends Resource
{
    protected static ?string $model = PemdiRiwayat::class;

    protected static ?string $slug = 'pemdi/riwayat';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|\UnitEnum|null $navigationGroup = 'PEMDI';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'Riwayat OPD';

    protected static ?string $pluralModelLabel = 'Riwayat OPD';

    public static function table(Table $table): Table
    {
        return PemdiRiwayatsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPemdiRiwayats::route('/'),
        ];
    }
}
