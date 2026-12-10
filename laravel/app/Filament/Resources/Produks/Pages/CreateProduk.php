<?php

namespace App\Filament\Resources\Produks\Pages;

use App\Filament\Resources\Produks\ProdukResource;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;

class CreateProduk extends CreateRecord
{
    protected static string $resource = ProdukResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (Filament::getCurrentPanel()?->getId() === 'petani') {
            $kelompok = auth()->user()->kelompokTani;
            abort_unless($kelompok?->status_verifikasi === 'disetujui', 403);
            $data['kelompok_tani_id'] = $kelompok->id;
        }

        return $data;
    }
}
