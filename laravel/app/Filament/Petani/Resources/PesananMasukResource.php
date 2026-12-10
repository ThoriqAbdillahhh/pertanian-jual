<?php

namespace App\Filament\Petani\Resources;

use App\Filament\Petani\Resources\PesananMasukResource\Pages\ListPesananMasuk;
use App\Filament\Petani\Resources\PesananMasukResource\Tables\PesananMasukTable;
use App\Models\Pesanan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PesananMasukResource extends Resource
{
    protected static ?string $model = Pesanan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?string $navigationLabel = 'Pesanan masuk';

    protected static ?string $modelLabel = 'pesanan';

    protected static ?string $pluralModelLabel = 'pesanan masuk';

    protected static ?string $slug = 'pesanan-masuk';

    public static function form(Schema $schema): Schema
    {
        return $schema;
    }

    public static function table(Table $table): Table
    {
        return PesananMasukTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['item.produk'])
            ->whereHas('kelompokTani', fn (Builder $group) => $group->where('user_id', auth()->id()));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPesananMasuk::route('/'),
        ];
    }
}
