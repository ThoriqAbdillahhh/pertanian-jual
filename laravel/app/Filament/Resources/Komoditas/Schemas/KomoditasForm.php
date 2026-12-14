<?php

namespace App\Filament\Resources\Komoditas\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class KomoditasForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nama')
                    ->required(),
                TextInput::make('satuan')
                    ->required(),
                TextInput::make('kode_sumber_harga')
                    ->numeric()
                    ->minValue(1)
                    ->helperText('ID Bapanas untuk harga konsumen nasional; nama dan satuan harus cocok. Kosongkan untuk harga manual.'),
                Toggle::make('aktif')
                    ->required(),
            ]);
    }
}
