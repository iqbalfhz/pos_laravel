<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('name'),
                TextEntry::make('email')
                    ->label('Email address'),
                TextEntry::make('email_verified_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('store.name')
                    ->label('Store')
                    ->placeholder('-'),
                TextEntry::make('roles.name')
                    ->badge()
                    ->label('Roles')
                    ->placeholder('No roles assigned'),
                TextEntry::make('permissions.name')
                    ->badge()
                    ->label('Direct Permissions')
                    ->placeholder('No direct permissions'),
            ]);
    }
}
