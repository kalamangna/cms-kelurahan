<?php

namespace App\Filament\Resources\KelurahanPotentials;

use App\Filament\Resources\KelurahanPotentials\Pages\CreateKelurahanPotential;
use App\Filament\Resources\KelurahanPotentials\Pages\EditKelurahanPotential;
use App\Filament\Resources\KelurahanPotentials\Pages\ListKelurahanPotentials;
use App\Filament\Resources\KelurahanPotentials\Schemas\KelurahanPotentialForm;
use App\Filament\Resources\KelurahanPotentials\Tables\KelurahanPotentialsTable;
use App\Models\KelurahanPotential;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class KelurahanPotentialResource extends Resource
{
    protected static ?string $model = KelurahanPotential::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Profil';

    protected static ?int $navigationSort = 4;

    public static function getModelLabel(): string
    {
        return 'Potensi Kelurahan';
    }

    public static function getPluralModelLabel(): string
    {
        return static::getModelLabel();
    }

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-sparkles';

    public static function form(Schema $schema): Schema
    {
        return KelurahanPotentialForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return KelurahanPotentialsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKelurahanPotentials::route('/'),
            'create' => CreateKelurahanPotential::route('/create'),
            'edit' => EditKelurahanPotential::route('/{record}/edit'),
        ];
    }
}
