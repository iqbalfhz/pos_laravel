# POS System Implementation Plan - Overview

## Project Overview

A multi-store Point of Sale (POS) system built with Laravel and Filament, supporting weight-based and unit-based products, shift management, inventory tracking, and comprehensive reporting.

## Target System Architecture

- **1 Branch** (e.g., Tangcity Mall)
- **Multiple Stores** within a branch (Store A, Store B, Store C)
- **Each Store** has:
    - Own products and inventory
    - At least 1 cash register (scalable)
    - Dedicated cashiers
- **Product Types**: WEIGHT (per gram) and EACH (per item)
- **Reporting**: Per-store and consolidated (master) reports based on user roles

## Technology Stack

### Core Framework

- Laravel 12.x
- Filament 4.x (Admin Panel)
- PHP 8.4+
- MySQL

### Required Plugins (Production-Ready)

1. **Role & Permission Management**
    - `spatie/laravel-permission`
    - `bezhanSalleh/filament-shield`

2. **Audit/Activity Logging**
    - `spatie/laravel-activitylog`

3. **Excel Export/Import**
    - `maatwebsite/excel`

4. **PDF Export** (Choose one)
    - Recommended: `spatie/laravel-pdf`
    - Lightweight: `barryvdh/laravel-dompdf`

### Optional Plugins (Recommended)

5. **Dashboard Charts**
    - `leandrocfe/filament-apex-charts`

6. **User Profile/2FA**
    - `jeffgreco13/filament-breezy`

## System Modules

### 1. POS Module

- Custom POS page for transactions
- Product scanning/searching
- Weight/unit input
- Shopping cart
- Checkout process

### 2. Operational Module

- Shift management (open/close)
- Cash in/out transactions
- Void/refund operations (supervisor/admin only)

### 3. Inventory Module

- Store products (pricing per store)
- Stock tracking
- Stock movements (audit trail)

### 4. Master Data Module

- Branches
- Stores
- Registers
- Products (global master)
- Users, roles, permissions

### 5. Reporting Module

- Sales reports (by date, store, cashier, shift)
- Shift reports
- Inventory reports
- Export to PDF/Excel

## Key Features

### Multi-Store Support

- Cashiers locked to specific stores
- Admins/Owners can view all stores or specific stores
- Store-specific pricing and inventory

### Inventory Management

- Real-time stock tracking
- Stock movement audit trail
- Support for weight-based (gram) and unit-based products

### Financial Tracking

- Shift-based cash management
- Multiple payment methods (Cash, QRIS, Transfer, Card)
- Split payments support
- Cash in/out tracking

### Security & Audit

- Role-based access control
- Activity logging
- Stock locking for concurrent transactions
- Soft deletes for critical data

## Data Conventions

- **Money**: Stored as integers with `_rp` suffix (to avoid rounding issues)
- **Quantity**: Stored as integers with `_units` suffix
    - WEIGHT products: units = grams
    - EACH products: units = items
- **Invoice Format**: `STORECODE-YYYYMMDD-XXXX`

## Implementation Phases

1. **Setup & Dependencies** - Install Laravel, Filament, and all plugins
2. **Database Schema** - Create migrations for all tables
3. **Models & Relationships** - Build Eloquent models
4. **Initial Data** - Create seeders for testing
5. **Filament Resources** - Build CRUD interfaces
6. **POS Functionality** - Implement checkout logic
7. **Reports & Exports** - Build reporting system
8. **Permissions & Scoping** - Implement role-based access
9. **Testing & Deployment** - Test and deploy

## Critical Production Considerations

1. **Race Condition Prevention**: Use `DB::transaction()` + `lockForUpdate()` on inventory
2. **Stock Audit**: All stock changes must create `stock_movements` records
3. **Shift Validation**: Cashiers can only transact during open shifts
4. **Data Integrity**: Use foreign key constraints and soft deletes
5. **Performance**: Proper indexing on frequently queried columns

## Success Criteria

- ✅ Multiple cashiers can operate simultaneously per store
- ✅ Accurate inventory tracking with full audit trail
- ✅ Role-based access control working correctly
- ✅ Reports generate accurate data and export properly
- ✅ System handles weight-based and unit-based products
- ✅ Shift management prevents unauthorized transactions
- ✅ No race conditions in multi-user scenarios

---

**Next Steps**: Review this overview, then proceed to detailed implementation plans in subsequent documents.
