<?php

namespace App\Filament\Resources\ServiceSurveys\Pages;

use App\Filament\Resources\ServiceSurveys\ServiceSurveyResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;

class ViewServiceSurvey extends ViewRecord
{
    protected static string $resource = ServiceSurveyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
