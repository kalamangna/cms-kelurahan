<?php

namespace App\Filament\Resources\ServiceSurveys\Pages;

use App\Filament\Actions\ServiceRecapAction;
use App\Filament\Resources\ServiceSurveys\ServiceSurveyResource;
use Filament\Resources\Pages\ListRecords;

class ListServiceSurveys extends ListRecords
{
    protected static string $resource = ServiceSurveyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ServiceRecapAction::make('service-surveys'),
        ];
    }
}
