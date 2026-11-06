<?php

namespace App\Filament\Resources\PemdiAspeks;

use App\Filament\Resources\PemdiAspeks\Pages\ListPemdiAspeks;
use App\Filament\Resources\PemdiAspeks\Schemas\PemdiAspekForm;
use App\Filament\Resources\PemdiAspeks\Tables\PemdiAspeksTable;
use App\Models\PemdiAspek;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PemdiAspekResource extends Resource
{
    protected static ?string $model = PemdiAspek::class;

    protected static ?string $slug = 'pemdi/aspek';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|\UnitEnum|null $navigationGroup = 'PEMDI';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Aspek PEMDI';

    protected static ?string $pluralModelLabel = 'Aspek PEMDI';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return PemdiAspekForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PemdiAspeksTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPemdiAspeks::route('/'),
        ];
    }
}
