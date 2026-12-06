<?php

namespace App\Filament\Resources\Pesanans\Tables;

use App\Models\Pesanan;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PesanansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('pembeli.name')
                    ->label('Pembeli')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('kelompokTani.nama')
                    ->label('Kelompok tani')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('total')
                    ->formatStateUsing(fn (int $state): string => 'Rp '.number_format($state, 0, ',', '.'))
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('penerusDana.name')
                    ->label('Dana diteruskan oleh'),
                TextColumn::make('dana_diteruskan_pada')
                    ->label('Waktu penerusan')
                    ->dateTime('d/m/Y H:i'),
            ])
            ->recordActions([
                Action::make('teruskanDana')
                    ->label('Teruskan dana')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Pesanan $record): bool => $record->status === 'diterima')
                    ->action(function (Pesanan $record): void {
                        $admin = User::query()->findOrFail(auth()->id());

                        if (! $record->teruskanDanaOleh($admin)) {
                            Notification::make()
                                ->title('Dana belum dapat diteruskan')
                                ->body('Pastikan pesanan berstatus diterima.')
                                ->danger()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title('Penerusan dana berhasil dicatat')
                            ->success()
                            ->send();
                    }),
            ]);
    }
}
