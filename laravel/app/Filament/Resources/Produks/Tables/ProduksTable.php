<?php

namespace App\Filament\Resources\Produks\Tables;

use App\Models\Produk;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProduksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('foto')
                    ->disk('public')
                    ->label('Foto'),
                TextColumn::make('nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('komoditas.nama')
                    ->label('Komoditas')
                    ->sortable(),
                TextColumn::make('kelompokTani.nama')
                    ->label('Kelompok tani')
                    ->sortable(),
                TextColumn::make('harga_petani')
                    ->label('Harga petani')
                    ->formatStateUsing(fn (int $state): string => 'Rp '.number_format($state, 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('stok')
                    ->label('Stok (kuning = menipis)')
                    ->badge()
                    ->color(fn (Produk $record): string => $record->stok <= config('stok.menipis_ambang')
                        ? 'warning'
                        : 'success')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'aktif' ? 'success' : 'gray')
                    ->sortable(),
                TextColumn::make('tanggal_panen')
                    ->label('Tanggal panen')
                    ->date('d/m/Y')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'aktif' => 'Aktif',
                        'nonaktif' => 'Nonaktif',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
