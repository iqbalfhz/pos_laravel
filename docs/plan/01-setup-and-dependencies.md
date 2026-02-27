# Phase 1: Setup and Dependencies

## Prerequisites

- PHP 8.4 or higher
- Composer 2.x
- Node.js & NPM (for Filament assets)
- MySQL 8.0+ or PostgreSQL 13+
- Git

## Installation Steps

### Step 1: Laravel Installation (If Fresh)

```bash
# If starting fresh
composer create-project laravel/laravel pos
cd pos

# Configure .env file
# Set database credentials, APP_NAME, etc.
```

### Step 2: Install Filament

```bash
composer require filament/filament:"^4.0"
php artisan filament:install --panels
```

**Configuration:**

- Default panel name: `admin`
- Creates `app/Providers/Filament/AdminPanelProvider.php`

### Step 3: Install Spatie Laravel Permission

```bash
composer require spatie/laravel-permission
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
php artisan migrate
```

**Files Created:**

- `config/permission.php`
- Migration: `create_permission_tables`

### Step 4: Install Filament Shield

```bash
composer require bezhansalleh/filament-shield:"^4.0"
php artisan vendor:publish --tag="filament-shield-config"
php artisan shield:install
```

**Configuration:**

- Creates `config/filament-shield.php`
- Generates super_admin role
- Auto-generates permissions for Filament resources

### Step 5: Install Spatie Activity Log

```bash
composer require spatie/laravel-activitylog
php artisan vendor:publish --provider="Spatie\Activitylog\ActivitylogServiceProvider" --tag="activitylog-migrations"
php artisan migrate
php artisan vendor:publish --provider="Spatie\Activitylog\ActivitylogServiceProvider" --tag="activitylog-config"
```

**Files Created:**

- `config/activitylog.php`
- Migration: `create_activity_log_table`

### Step 6: Install Maatwebsite Excel

```bash
composer require maatwebsite/excel
php artisan vendor:publish --provider="Maatwebsite\Excel\ExcelServiceProvider" --tag=config
```

**Files Created:**

- `config/excel.php`

### Step 7: Install PDF Library (Choose One)

**Option A: Spatie Laravel PDF (Recommended)**

```bash
composer require spatie/laravel-pdf
php artisan vendor:publish --provider="Spatie\LaravelPdf\LaravelPdfServiceProvider" --tag="config"
```

**Option B: Barry vd. Heuvel DomPDF (Lightweight)**

```bash
composer require barryvdh/laravel-dompdf
php artisan vendor:publish --provider="Barryvdh\DomPDF\ServiceProvider"
```

### Step 8: Install Optional Plugins

**Filament Apex Charts**

```bash
composer require leandrocfe/filament-apex-charts:"^4.0"
```

**Filament Breezy (Profile, 2FA)**

```bash
composer require jeffgreco13/filament-breezy:"^4.0"
php artisan breezy:install
```

## Environment Configuration

### .env File Updates

```env
APP_NAME="POS System"
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pos_system
DB_USERNAME=root
DB_PASSWORD=

# Filament
FILAMENT_FILESYSTEM_DISK=public

# Session (important for multi-user)
SESSION_DRIVER=database
SESSION_LIFETIME=120

# Cache (recommended for production)
CACHE_DRIVER=redis
QUEUE_CONNECTION=redis
```

### Session Table Migration

```bash
php artisan session:table
php artisan migrate
```

## Publish and Configure

### Filament Configuration

Edit `app/Providers/Filament/AdminPanelProvider.php`:

```php
use Filament\Panel;
use Filament\PanelProvider;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        ->default()
        ->id('admin')
        ->path('admin')
        ->login()
        ->colors([
            'primary' => '#10b981', // Customize
        ])
        ->favicon(asset('images/favicon.png'))
        ->brandName('POS System')
        ->plugins([
            FilamentShieldPlugin::make()
                ->gridColumns([
                    'default' => 1,
                    'sm' => 2,
                    'lg' => 3
                ])
                ->sectionColumnSpan(1)
                ->checkboxListColumns([
                    'default' => 1,
                    'sm' => 2,
                    'lg' => 4,
                ]),
        ])
        ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
        ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
        ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
        ->middleware([
            \Filament\Http\Middleware\Authenticate::class,
        ])
        ->authMiddleware([
            \Filament\Http\Middleware\Authenticate::class,
        ]);
}
```

## Create Initial Super Admin

```bash
php artisan shield:super-admin
```

Enter:

- Name
- Email
- Password

## Verify Installation

```bash
# Clear caches
php artisan optimize:clear

# Run migrations
php artisan migrate:fresh

# Create super admin
php artisan shield:super-admin

# Serve application
php artisan serve
```

Visit: `http://localhost:8000/admin`

## NPM Dependencies

```bash
npm install
npm run build
```

## Git Ignore Updates

Ensure `.gitignore` includes:

```
/node_modules
/public/hot
/public/storage
/storage/*.key
/vendor
.env
.env.backup
.phpunit.result.cache
npm-debug.log
yarn-error.log
```

## Checklist

- [ ] Laravel installed and configured
- [ ] Database created and connected
- [ ] Filament installed
- [ ] Spatie Permission installed
- [ ] Filament Shield installed
- [ ] Activity Log installed
- [ ] Excel export installed
- [ ] PDF library installed
- [ ] Optional plugins installed (charts, breezy)
- [ ] Session driver set to database
- [ ] Super admin created
- [ ] Can access `/admin` panel
- [ ] All migrations run successfully

---

**Next Phase**: Database Migrations (see `02-database-migrations.md`)
