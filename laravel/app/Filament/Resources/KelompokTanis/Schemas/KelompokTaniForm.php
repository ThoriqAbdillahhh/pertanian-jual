<?php

namespace App\Filament\Resources\KelompokTanis\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class KelompokTaniForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('user_id')
                    ->required()
                    ->numeric(),
                TextInput::make('nama')
                    ->required(),
                TextInput::make('wilayah')
                    ->required(),
                Textarea::make('alamat_titik_kumpul')
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('ongkir_manual')
                    ->label('Tarif ekspedisi manual (Rp)')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->required(),
                Select::make('status_verifikasi')
                    ->required()
                    ->options([
                        'menunggu' => 'Menunggu',
                        'disetujui' => 'Disetujui',
                        'ditolak' => 'Ditolak',
                    ])
                    ->default('menunggu'),
                Textarea::make('dokumen_verifikasi')
                    ->columnSpanFull(),
                Textarea::make('catatan_admin')
                    ->columnSpanFull(),
            ]);
    }
}
