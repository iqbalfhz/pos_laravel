<?php

namespace App\Filament\Resources\Inventories\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class InventoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('store_product_id')
                    ->relationship('storeProduct', 'id')
                    ->required(),
                TextInput::make('stock_units')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }
}
