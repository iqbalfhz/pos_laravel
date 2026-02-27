<?php

namespace App\Filament\Resources\StoreProducts;

use App\Filament\Resources\StoreProducts\Pages\CreateStoreProduct;
use App\Filament\Resources\StoreProducts\Pages\EditStoreProduct;
use App\Filament\Resources\StoreProducts\Pages\ListStoreProducts;
use App\Filament\Resources\StoreProducts\Pages\ViewStoreProduct;
use App\Filament\Resources\StoreProducts\Schemas\StoreProductForm;
use App\Filament\Resources\StoreProducts\Schemas\StoreProductInfolist;
use App\Filament\Resources\StoreProducts\Tables\StoreProductsTable;
use App\Models\StoreProduct;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class StoreProductResource extends Resource
{
    protected static ?string $model = StoreProduct::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static UnitEnum|string|null $navigationGroup = 'Inventory';

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'name';

    public static function canViewAny(): bool
    {
        return auth()->user()->can('viewAny', StoreProduct::class);
    }

    public static function canCreate(): bool
    {
        return auth()->user()->can('create', StoreProduct::class);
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
        return auth()->user()->can('viewAny', StoreProduct::class);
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
        return StoreProductForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return StoreProductInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StoreProductsTable::configure($table);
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
            'index' => ListStoreProducts::route('/'),
            'create' => CreateStoreProduct::route('/create'),
            'view' => ViewStoreProduct::route('/{record}'),
            'edit' => EditStoreProduct::route('/{record}/edit'),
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
