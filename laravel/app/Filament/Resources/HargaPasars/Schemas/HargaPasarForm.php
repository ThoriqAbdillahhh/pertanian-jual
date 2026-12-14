<?php

namespace App\Filament\Resources\HargaPasars\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class HargaPasarForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('komoditas_id')
                    ->relationship('komoditas', 'nama')
                    ->searchable()
                    ->preload()
                    ->required(),
                DatePicker::make('tanggal')
                    ->default(now())
                    ->required(),
                TextInput::make('harga')
                    ->label('Harga per satuan (Rp)')
                    ->numeric()
                    ->minValue(1)
                    ->required(),
                TextInput::make('wilayah')
                    ->default('Nasional')
                    ->maxLength(255)
                    ->required(),
                TextInput::make('sumber')
                    ->default('Manual admin')
                    ->maxLength(255)
                    ->helperText('Nama sumber atau keterangan input manual.')
                    ->required(),
            ]);
    }
}
