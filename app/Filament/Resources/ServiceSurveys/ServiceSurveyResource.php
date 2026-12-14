<?php

namespace App\Filament\Resources\ServiceSurveys;

use App\Filament\Resources\ServiceSurveys\Pages\ListServiceSurveys;
use App\Filament\Resources\ServiceSurveys\Pages\ViewServiceSurvey;
use App\Filament\Resources\ServiceSurveys\Schemas\ServiceSurveyInfolist;
use App\Filament\Resources\ServiceSurveys\Tables\ServiceSurveysTable;
use App\Models\ServiceSurvey;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ServiceSurveyResource extends Resource
{
    protected static ?string $model = ServiceSurvey::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string|\UnitEnum|null $navigationGroup = 'Layanan';

    protected static ?string $navigationLabel = 'Survei Kepuasan';

    protected static ?int $navigationSort = 4;

    public static function getModelLabel(): string
    {
        return 'Survei Kepuasan';
    }

    public static function getPluralModelLabel(): string
    {
        return static::getModelLabel();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return ServiceSurveyInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ServiceSurveysTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServiceSurveys::route('/'),
            'view' => ViewServiceSurvey::route('/{record}'),
        ];
    }
}
