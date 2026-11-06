<?php

namespace App\Filament\Resources\PemdiIndikators;

use App\Filament\Resources\PemdiIndikators\Pages\CreatePemdiIndikator;
use App\Filament\Resources\PemdiIndikators\Pages\EditPemdiIndikator;
use App\Filament\Resources\PemdiIndikators\Pages\ListPemdiIndikators;
use App\Filament\Resources\PemdiIndikators\RelationManagers\BerkasRelationManager;
use App\Filament\Resources\PemdiIndikators\Schemas\PemdiIndikatorForm;
use App\Filament\Resources\PemdiIndikators\Tables\PemdiIndikatorsTable;
use App\Models\PemdiIndikator;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/** Indikator Indeks PEMDI; berkas pendukungnya diunggah di halaman ubah (BerkasRelationManager). */
class PemdiIndikatorResource extends Resource
{
    protected static ?string $model = PemdiIndikator::class;

    protected static ?string $slug = 'pemdi/indikator';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|\UnitEnum|null $navigationGroup = 'PEMDI';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Indikator PEMDI';

    protected static ?string $pluralModelLabel = 'Indikator PEMDI';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return PemdiIndikatorForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PemdiIndikatorsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            BerkasRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPemdiIndikators::route('/'),
            'create' => CreatePemdiIndikator::route('/create'),
            'edit' => EditPemdiIndikator::route('/{record}/edit'),
        ];
    }
}
