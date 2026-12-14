<?php

namespace App\Filament\Resources\HargaPasars;

use App\Filament\Resources\HargaPasars\Pages\CreateHargaPasar;
use App\Filament\Resources\HargaPasars\Pages\EditHargaPasar;
use App\Filament\Resources\HargaPasars\Pages\ListHargaPasars;
use App\Filament\Resources\HargaPasars\Schemas\HargaPasarForm;
use App\Filament\Resources\HargaPasars\Tables\HargaPasarsTable;
use App\Models\HargaPasar;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class HargaPasarResource extends Resource
{
    protected static ?string $model = HargaPasar::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Harga Pasar';

    protected static ?string $modelLabel = 'harga pasar';

    protected static ?string $pluralModelLabel = 'harga pasar';

    public static function form(Schema $schema): Schema
    {
        return HargaPasarForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HargaPasarsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHargaPasars::route('/'),
            'create' => CreateHargaPasar::route('/create'),
            'edit' => EditHargaPasar::route('/{record}/edit'),
        ];
    }
}
