<?php

namespace App\Filament\Resources\InformationRequests\Pages;

use App\Filament\Actions\ServiceRecapAction;
use App\Filament\Resources\InformationRequests\InformationRequestResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListInformationRequests extends ListRecords
{
    protected static string $resource = InformationRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ServiceRecapAction::make('information-requests'),
            CreateAction::make(),
        ];
    }
}
