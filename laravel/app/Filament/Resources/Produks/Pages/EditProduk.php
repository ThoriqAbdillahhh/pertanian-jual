<?php

namespace App\Filament\Resources\Produks\Pages;

use App\Filament\Resources\Produks\ProdukResource;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;

class EditProduk extends EditRecord
{
    protected static string $resource = ProdukResource::class;

    protected function getHeaderActions(): array
    {
        return Filament::getCurrentPanel()?->getId() === 'admin'
            ? [DeleteAction::make()]
            : [];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (Filament::getCurrentPanel()?->getId() === 'petani') {
            $kelompok = auth()->user()->kelompokTani;
            abort_unless($kelompok?->status_verifikasi === 'disetujui', 403);
            $data['kelompok_tani_id'] = $kelompok->id;
        }

        return $data;
    }
}
