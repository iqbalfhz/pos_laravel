<?php

namespace App\Filament\Resources\Shifts\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ShiftInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('store.name')
                    ->label('Store'),
                TextEntry::make('register.name')
                    ->label('Register'),
                TextEntry::make('cashier.name')
                    ->label('Cashier'),
                TextEntry::make('status'),
                TextEntry::make('opening_cash_rp')
                    ->numeric(),
                TextEntry::make('closing_cash_rp')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('expected_cash_rp')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('difference_rp')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('opened_at')
                    ->dateTime(),
                TextEntry::make('closed_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
