<?php

namespace App\Filament\Resources\HargaPasars\Pages;

use App\Filament\Resources\HargaPasars\HargaPasarResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListHargaPasars extends ListRecords
{
    protected static string $resource = HargaPasarResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
