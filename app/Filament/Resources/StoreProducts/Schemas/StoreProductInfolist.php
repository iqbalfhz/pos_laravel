<?php

namespace App\Filament\Resources\StoreProducts\Schemas;

use App\Models\StoreProduct;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class StoreProductInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('store.name')
                    ->label('Store'),
                TextEntry::make('product.name')
                    ->label('Product'),
                TextEntry::make('price_per_unit_rp')
                    ->numeric(),
                TextEntry::make('cost_per_unit_rp')
                    ->numeric()
                    ->placeholder('-'),
                IconEntry::make('is_active')
                    ->boolean(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('deleted_at')
                    ->dateTime()
                    ->visible(fn (StoreProduct $record): bool => $record->trashed()),
            ]);
    }
}
