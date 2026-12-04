<?php

namespace App\Filament\Resources\KelurahanPotentials\Pages;

use App\Filament\Resources\KelurahanPotentials\KelurahanPotentialResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListKelurahanPotentials extends ListRecords
{
    protected static string $resource = KelurahanPotentialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
