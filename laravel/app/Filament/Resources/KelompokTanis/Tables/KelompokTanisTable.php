<?php

namespace App\Filament\Resources\KelompokTanis\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class KelompokTanisTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user_id')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('nama')
                    ->searchable(),
                TextColumn::make('wilayah')
                    ->searchable(),
                TextColumn::make('status_verifikasi')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('setujui')
                    ->label('Setujui')
                    ->color('success')
                    ->visible(fn ($record) => $record->status_verifikasi !== 'disetujui')
                    ->action(function ($record): void {
                        $record->update(['status_verifikasi' => 'disetujui', 'catatan_admin' => null]);
                        $record->pemilik?->syncRoles(['petani']);
                    }),
                Action::make('tolak')
                    ->label('Tolak')
                    ->color('danger')
                    ->schema([
                        Textarea::make('catatan_admin')->label('Catatan')->required(),
                    ])
                    ->action(function ($record, array $data): void {
                        $record->update([
                            'status_verifikasi' => 'ditolak',
                            'catatan_admin' => $data['catatan_admin'],
                        ]);
                        $record->pemilik?->syncRoles(['pembeli']);
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
