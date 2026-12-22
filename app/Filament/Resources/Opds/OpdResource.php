<?php

namespace App\Filament\Resources\Opds;

use App\Filament\Resources\Opds\Pages\ListOpds;
use App\Filament\Resources\Opds\Schemas\OpdForm;
use App\Filament\Resources\Opds\Tables\OpdsTable;
use App\Models\Opd;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/** OPD yang boleh mengunggah berkas PEMDI dari situs publik, beserta kodenya. */
class OpdResource extends Resource
{
    protected static ?string $model = Opd::class;

    protected static ?string $slug = 'pemdi/opd';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|\UnitEnum|null $navigationGroup = 'PEMDI';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'OPD';

    protected static ?string $pluralModelLabel = 'OPD';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return OpdForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return OpdsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOpds::route('/'),
        ];
    }
}
