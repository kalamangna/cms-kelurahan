<?php

namespace App\Filament\Resources\Lingkungans\Pages;

use App\Filament\Resources\Lingkungans\LingkunganResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLingkungan extends EditRecord
{
    protected static string $resource = LingkunganResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
