<?php

namespace App\Filament\Resources\InformationRequests;

use App\Filament\Resources\InformationRequests\Pages\CreateInformationRequest;
use App\Filament\Resources\InformationRequests\Pages\EditInformationRequest;
use App\Filament\Resources\InformationRequests\Pages\ListInformationRequests;
use App\Filament\Resources\InformationRequests\Schemas\InformationRequestForm;
use App\Filament\Resources\InformationRequests\Tables\InformationRequestsTable;
use App\Models\InformationRequest;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class InformationRequestResource extends Resource
{
    protected static ?string $model = InformationRequest::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-magnifying-glass';

    protected static string|\UnitEnum|null $navigationGroup = 'Layanan';

    protected static ?string $navigationLabel = 'Permohonan PPID';

    protected static ?int $navigationSort = 4;

    public static function getModelLabel(): string
    {
        return 'Permohonan Informasi PPID';
    }

    public static function getPluralModelLabel(): string
    {
        return static::getModelLabel();
    }

    public static function form(Schema $schema): Schema
    {
        return InformationRequestForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InformationRequestsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInformationRequests::route('/'),
            'create' => CreateInformationRequest::route('/create'),
            'edit' => EditInformationRequest::route('/{record}/edit'),
        ];
    }
}
