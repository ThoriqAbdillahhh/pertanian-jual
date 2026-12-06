<?php

namespace App\Filament\Resources\Tikets\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class TiketForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('pembuat', 'name')
                    ->required(),
                TextInput::make('kategori')
                    ->required(),
                TextInput::make('subjek')
                    ->required(),
                Select::make('status')
                    ->options([
                        'baru' => 'Baru',
                        'diproses' => 'Diproses',
                        'selesai' => 'Selesai',
                    ])
                    ->required(),
                Select::make('pesanan_id')
                    ->relationship('pesanan', 'kode'),
            ]);
    }
}
