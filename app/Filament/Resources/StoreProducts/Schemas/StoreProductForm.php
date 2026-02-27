<?php

namespace App\Filament\Resources\StoreProducts\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class StoreProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('store_id')
                    ->relationship('store', 'name')
                    ->required(),
                Select::make('product_id')
                    ->relationship('product', 'name')
                    ->required(),
                TextInput::make('price_per_unit_rp')
                    ->required()
                    ->numeric(),
                TextInput::make('cost_per_unit_rp')
                    ->numeric(),
                Toggle::make('is_active')
                    ->required(),
            ]);
    }
}
