<?php

namespace App\Filament\Resources\ServiceRequests\Pages;

use App\Filament\Actions\ServiceRecapAction;
use App\Filament\Resources\ServiceRequests\ServiceRequestResource;
use Filament\Resources\Pages\ListRecords;

class ListServiceRequests extends ListRecords
{
    protected static string $resource = ServiceRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ServiceRecapAction::make('service-requests'),
        ];
    }
}
