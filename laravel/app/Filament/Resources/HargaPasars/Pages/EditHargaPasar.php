<?php

namespace App\Filament\Resources\HargaPasars\Pages;

use App\Filament\Resources\HargaPasars\HargaPasarResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditHargaPasar extends EditRecord
{
    protected static string $resource = HargaPasarResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
