# README - Implementation Plan

## Introduction

This directory contains a comprehensive, step-by-step implementation plan for building a multi-store POS (Point of Sale) system using Laravel and Filament.

## Plan Documents

Read the documents in order:

1. **[00-overview.md](00-overview.md)** - Project overview, architecture, and success criteria
2. **[01-setup-and-dependencies.md](01-setup-and-dependencies.md)** - Laravel, Filament, and plugin installation
3. **[02-database-migrations.md](02-database-migrations.md)** - Complete database schema with all tables
4. **[03-models-and-relationships.md](03-models-and-relationships.md)** - Eloquent models and relationships
5. **[04-seeders.md](04-seeders.md)** - Initial data and test accounts
6. **[05-filament-resources.md](05-filament-resources.md)** - CRUD interfaces for all modules
7. **[06-pos-functionality.md](06-pos-functionality.md)** - Core POS page and checkout logic
8. **[07-reports-and-exports.md](07-reports-and-exports.md)** - Reporting system with PDF/Excel exports
9. **[08-permissions-and-scoping.md](08-permissions-and-scoping.md)** - Role-based access control
10. **[09-testing-and-deployment.md](09-testing-and-deployment.md)** - Testing, optimization, and deployment

## Quick Start

### Prerequisites

- PHP 8.4+
- Composer 2.x
- MySQL 8.0+ or PostgreSQL 13+
- Node.js & NPM
- Git

### Installation Steps

```bash
# 1. Install Laravel (if fresh project)
composer create-project laravel/laravel pos
cd pos

# 2. Follow Phase 1: Setup and Dependencies
# See 01-setup-and-dependencies.md

# 3. Create database and configure .env
# Set DB_DATABASE, DB_USERNAME, DB_PASSWORD

# 4. Run migrations and seeders
php artisan migrate:fresh --seed

# 5. Create super admin
php artisan shield:super-admin

# 6. Start development server
php artisan serve
```

Visit `http://localhost:8000/admin`

## System Features

### Core Modules

- **POS System** - Real-time point of sale with cart and checkout
- **Multi-Store Management** - Support for multiple stores within a branch
- **Inventory Tracking** - Weight-based and unit-based products
- **Shift Management** - Cash drawer open/close tracking
- **Sales Reporting** - Comprehensive reports with filters and exports
- **Role-Based Access** - 5 roles with granular permissions
- **Audit Trail** - Complete activity logging and stock movements

### Technical Highlights

- **Transaction Safety** - Database locking prevents race conditions
- **Stock Audit** - All inventory changes tracked
- **Multi-Payment** - Support for multiple payment methods
- **Data Scoping** - Users see only their store's data
- **Export Capabilities** - PDF and Excel export for reports
- **Invoice Generation** - Auto-generated invoice numbers

## User Roles

| Role          | Access Level       | Permissions                     |
| ------------- | ------------------ | ------------------------------- |
| Super Admin   | Full system access | Everything                      |
| Owner         | All stores         | View/manage all stores, reports |
| Store Manager | Single store       | Manage store, inventory, staff  |
| Supervisor    | Single store       | POS, void sales, view reports   |
| Cashier       | Single store       | POS only, own shifts            |

## Test Accounts (After Seeding)

```
Super Admin: admin@pos.com / password
Owner: owner@pos.com / password
Manager A: manager.a@pos.com / password
Cashier A1: cashier.a1@pos.com / password
```

## Project Structure

```
pos/
├── app/
│   ├── Filament/
│   │   ├── Pages/          # Custom pages (POS, Reports)
│   │   └── Resources/      # CRUD resources
│   ├── Models/             # Eloquent models
│   ├── Policies/           # Authorization policies
│   ├── Services/           # Business logic
│   └── Exports/            # Excel exports
├── database/
│   ├── migrations/         # Database schema
│   └── seeders/            # Initial data
├── resources/
│   └── views/
│       ├── filament/       # Filament views
│       └── reports/        # PDF templates
└── docs/
    ├── Dokumentasi_Pos.md  # Original documentation
    └── plan/               # Implementation plan (this folder)
```

## Implementation Timeline

### Week 1: Foundation

- Day 1-2: Setup, dependencies, database migrations
- Day 3-4: Models, relationships, seeders
- Day 5: Filament resources (basic CRUD)

### Week 2: Core Features

- Day 1-2: POS functionality and checkout service
- Day 3-4: Reports and export system
- Day 5: Permissions and access control

### Week 3: Polish & Deploy

- Day 1-2: Testing and bug fixes
- Day 3-4: Performance optimization
- Day 5: Deployment and documentation

## Development Tips

### Best Practices

1. **Always use transactions** for multi-step operations
2. **Lock inventory** before stock changes
3. **Log all activities** for audit trail
4. **Scope queries** by store for users with store_id
5. **Test permissions** for each role thoroughly

### Common Pitfalls to Avoid

- ❌ Don't skip stock locking in checkout
- ❌ Don't allow checkout without open shift
- ❌ Don't show other stores' data to store users
- ❌ Don't forget to create stock movements
- ❌ Don't use floats for money (use integers)

### Database Conventions

- **Money**: Integer with `_rp` suffix (e.g., `price_rp`)
- **Quantity**: Integer with `_units` suffix
    - Weight products: units = grams
    - Each products: units = items
- **Invoice Format**: `STORECODE-YYYYMMDD-XXXX`

## Troubleshooting

### Common Issues

**Issue**: "Shift is not open"

- **Solution**: Create an open shift before using POS

**Issue**: "Insufficient stock"

- **Solution**: Add inventory via store products

**Issue**: "Access denied"

- **Solution**: Check user role and permissions

**Issue**: Race condition on inventory

- **Solution**: Ensure `lockForUpdate()` is used in checkout

## Extending the System

### Adding New Features

1. Create migration for new table
2. Create model with relationships
3. Create Filament resource
4. Add permissions in seeder
5. Create policy for authorization
6. Add tests

### Example: Adding Categories

```bash
# 1. Migration
php artisan make:migration create_categories_table

# 2. Model
php artisan make:model Category

# 3. Resource
php artisan make:filament-resource Category

# 4. Update permissions
# Add to RoleAndPermissionSeeder

# 5. Policy
php artisan make:policy CategoryPolicy --model=Category

# 6. Test
php artisan make:test CategoryTest
```

## Support & Resources

- **Laravel Docs**: https://laravel.com/docs
- **Filament Docs**: https://filamentphp.com/docs
- **Spatie Packages**: https://spatie.be/docs/laravel-permission
- **Original Documentation**: `../Dokumentasi_Pos.md`

## License & Credits

Built with:

- Laravel 12.x
- Filament 4.x
- Spatie Laravel Permission
- Maatwebsite Excel
- And other amazing open-source packages

## Next Steps

1. Read through all plan documents (00-09)
2. Set up development environment
3. Follow Phase 1: Setup and Dependencies
4. Work through each phase sequentially
5. Test thoroughly at each step
6. Deploy to production

**Good luck with your implementation!** 🚀

---

_For questions or clarifications, refer to the original documentation or create detailed implementation notes as you progress._
