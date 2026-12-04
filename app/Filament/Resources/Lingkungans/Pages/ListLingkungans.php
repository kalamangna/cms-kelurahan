<?php

namespace App\Filament\Resources\Lingkungans\Pages;

use App\Filament\Resources\Lingkungans\LingkunganResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListLingkungans extends ListRecords
{
    protected static string $resource = LingkunganResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
