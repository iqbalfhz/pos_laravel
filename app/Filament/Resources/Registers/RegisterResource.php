<?php

namespace App\Filament\Resources\Registers;

use App\Filament\Resources\Registers\Pages\CreateRegister;
use App\Filament\Resources\Registers\Pages\EditRegister;
use App\Filament\Resources\Registers\Pages\ListRegisters;
use App\Filament\Resources\Registers\Pages\ViewRegister;
use App\Filament\Resources\Registers\Schemas\RegisterForm;
use App\Filament\Resources\Registers\Schemas\RegisterInfolist;
use App\Filament\Resources\Registers\Tables\RegistersTable;
use App\Models\Register;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class RegisterResource extends Resource
{
    protected static ?string $model = Register::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static UnitEnum|string|null $navigationGroup = 'Management';

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'name';

    public static function canViewAny(): bool
    {
        return auth()->user()->can('viewAny', Register::class);
    }

    public static function canCreate(): bool
    {
        return auth()->user()->can('create', Register::class);
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()->can('update', $record);
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()->can('delete', $record);
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()->can('view', $record);
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->can('viewAny', Register::class);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        // Scope to user's store if they have one
        $user = auth()->user();
        if ($user->store_id && ! $user->hasRole(['super_admin', 'owner'])) {
            $query->where('store_id', $user->store_id);
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return RegisterForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return RegisterInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RegistersTable::configure($table);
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
            'index' => ListRegisters::route('/'),
            'create' => CreateRegister::route('/create'),
            'view' => ViewRegister::route('/{record}'),
            'edit' => EditRegister::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
