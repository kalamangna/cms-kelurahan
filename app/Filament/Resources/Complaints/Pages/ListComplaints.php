<?php

namespace App\Filament\Resources\Complaints\Pages;

use App\Filament\Actions\ServiceRecapAction;
use App\Filament\Resources\Complaints\ComplaintResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListComplaints extends ListRecords
{
    protected static string $resource = ComplaintResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ServiceRecapAction::make('complaints'),
            CreateAction::make(),
        ];
    }
}
