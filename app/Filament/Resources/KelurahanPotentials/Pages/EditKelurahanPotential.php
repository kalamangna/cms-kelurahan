<?php

namespace App\Filament\Resources\KelurahanPotentials\Pages;

use App\Filament\Resources\KelurahanPotentials\KelurahanPotentialResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditKelurahanPotential extends EditRecord
{
    protected static string $resource = KelurahanPotentialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
