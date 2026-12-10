<?php

namespace App\Filament\Petani\Resources\PesananMasukResource\Tables;

use App\Models\Pesanan;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PesananMasukTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode')
                    ->label('Kode pesanan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('pembeli.name')
                    ->label('Pembeli')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('ringkasan_produk')
                    ->label('Produk dan jumlah')
                    ->state(fn (Pesanan $record): string => $record->item
                        ->map(fn ($item): string => "{$item->produk->nama} × {$item->jumlah}")
                        ->implode(', '))
                    ->wrap(),
                TextColumn::make('total')
                    ->label('Total')
                    ->formatStateUsing(fn (int $state): string => 'Rp '.number_format($state, 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('metode_pengiriman')
                    ->label('Pengiriman')
                    ->formatStateUsing(fn (string $state): string => $state === 'self_pickup'
                        ? 'Ambil di titik kumpul'
                        : 'Ekspedisi'),
                TextColumn::make('alamat_kirim')
                    ->label('Alamat kirim')
                    ->limit(40)
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'dibayar_ditahan' => 'Menunggu dikirim',
                        'dikirim' => 'Dikirim',
                        'diterima' => 'Diterima',
                        'dana_diteruskan' => 'Dana diteruskan',
                        'dibatalkan' => 'Dibatalkan',
                    ]),
            ])
            ->recordActions([
                Action::make('tandaiDikirim')
                    ->label('Tandai dikirim')
                    ->icon(Heroicon::OutlinedTruck)
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Pesanan $record): bool => $record->status === 'dibayar_ditahan')
                    ->action(function (Pesanan $record): void {
                        if (! $record->tandaiDikirim()) {
                            Notification::make()
                                ->title('Status pesanan sudah berubah')
                                ->body('Muat ulang daftar pesanan dan coba lagi.')
                                ->danger()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title('Pesanan ditandai dikirim')
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
