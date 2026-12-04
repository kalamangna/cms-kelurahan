<?php

namespace App\Filament\Resources\Lingkungans;

use App\Filament\Resources\Lingkungans\Pages\CreateLingkungan;
use App\Filament\Resources\Lingkungans\Pages\EditLingkungan;
use App\Filament\Resources\Lingkungans\Pages\ListLingkungans;
use App\Filament\Resources\Lingkungans\Schemas\LingkunganForm;
use App\Filament\Resources\Lingkungans\Tables\LingkungansTable;
use App\Models\Lingkungan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class LingkunganResource extends Resource
{
    protected static ?string $model = Lingkungan::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Kependudukan';

    protected static ?string $navigationLabel = 'Lingkungan';

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return 'Lingkungan';
    }

    public static function getPluralModelLabel(): string
    {
        return static::getModelLabel();
    }

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-map-pin';

    public static function form(Schema $schema): Schema
    {
        return LingkunganForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LingkungansTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLingkungans::route('/'),
            'create' => CreateLingkungan::route('/create'),
            'edit' => EditLingkungan::route('/{record}/edit'),
        ];
    }
}
