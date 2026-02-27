<?php

namespace App\Filament\Resources\Shifts\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ShiftForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('store_id')
                    ->relationship('store', 'name')
                    ->required(),
                Select::make('register_id')
                    ->relationship('register', 'name')
                    ->required(),
                Select::make('cashier_id')
                    ->relationship('cashier', 'name')
                    ->required(),
                TextInput::make('status')
                    ->required()
                    ->default('OPEN'),
                TextInput::make('opening_cash_rp')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('closing_cash_rp')
                    ->numeric(),
                TextInput::make('expected_cash_rp')
                    ->numeric(),
                TextInput::make('difference_rp')
                    ->numeric(),
                DateTimePicker::make('opened_at')
                    ->required(),
                DateTimePicker::make('closed_at'),
            ]);
    }
}
