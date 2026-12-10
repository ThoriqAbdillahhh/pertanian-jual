<?php

namespace App\Filament\Resources\Produks\Schemas;

use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ProdukForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('kelompok_tani_id')
                    ->label('Kelompok tani')
                    ->relationship(
                        'kelompokTani',
                        'nama',
                        modifyQueryUsing: fn ($query) => $query->where('status_verifikasi', 'disetujui'),
                    )
                    ->searchable()
                    ->preload()
                    ->required(fn (): bool => Filament::getCurrentPanel()?->getId() !== 'petani')
                    ->visible(fn (): bool => Filament::getCurrentPanel()?->getId() !== 'petani'),
                Select::make('komoditas_id')
                    ->label('Komoditas')
                    ->relationship('komoditas', 'nama')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('nama')
                    ->label('Nama produk')
                    ->required()
                    ->maxLength(255),
                TextInput::make('harga_petani')
                    ->label('Harga jual petani (Rp)')
                    ->numeric()
                    ->minValue(1)
                    ->required(),
                TextInput::make('stok')
                    ->label('Stok tersedia')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->required(),
                Select::make('status')
                    ->options([
                        'aktif' => 'Aktif',
                        'nonaktif' => 'Nonaktif',
                    ])
                    ->default('aktif')
                    ->required(),
                DatePicker::make('tanggal_panen')
                    ->label('Tanggal panen')
                    ->native(false),
                FileUpload::make('foto')
                    ->label('Foto produk')
                    ->image()
                    ->disk('public')
                    ->directory('produk')
                    ->maxSize(5120),
                Textarea::make('spesifikasi_panen')
                    ->label('Spesifikasi panen')
                    ->rows(4)
                    ->columnSpanFull(),
                Textarea::make('deskripsi')
                    ->label('Deskripsi')
                    ->rows(4)
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }
}
