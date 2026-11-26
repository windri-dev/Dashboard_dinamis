# 📊 Dashboard Dinamis v1.1.0 - Dokumentasi Lengkap

## 📑 Daftar Isi
1. [Ringkasan Proyek](#ringkasan-proyek)
2. [Teknologi & Dependensi](#teknologi--dependensi)
3. [Struktur Direktori Lengkap](#struktur-direktori-lengkap)
4. [Fitur Utama](#fitur-utama)
5. [Arsitektur Sistem](#arsitektur-sistem)
6. [Database Schema](#database-schema)
7. [Panduan Setup & Instalasi](#panduan-setup--instalasi)
8. [Panduan Penggunaan](#panduan-penggunaan)
9. [API Documentation](#api-documentation)
10. [Security & Best Practices](#security--best-practices)
11. [Troubleshooting](#troubleshooting)

---

## Ringkasan Proyek

**Dashboard Dinamis** adalah sistem manajemen database dinamis berbasis Laravel 11 yang memungkinkan pengguna untuk:

✅ Membuat dan mengelola tabel database tanpa menulis kode  
✅ Membangun menu navigasi secara dinamis  
✅ Mengontrol akses dengan sistem RBAC (Role-Based Access Control)  
✅ Membuat API RESTful otomatis untuk semua tabel  
✅ Menghasilkan data secara cerdas dengan pattern detection  
✅ Melakukan backup, restore, dan import data  
✅ Mengelola user dengan autentikasi 2FA  

**Target Pengguna**: Administrator, Manager Database, Developer

**Status**: Production-Ready v1.1.0

---

## Teknologi & Dependensi

### Backend Stack
```json
{
  "php": "^8.2",
  "laravel": "^11.31",
  "laravel/sanctum": "^4.0",
  "bacon/bacon-qr-code": "^3.0",
  "intervention/image": "^3.11",
  "pragmarx/google2fa-laravel": "^2.3",
  "doctrine/dbal": "^4.3"
}
```

### Frontend Stack
```json
{
  "vite": "^6.0.11",
  "tailwindcss": "^3.4.17",
  "axios": "^1.7.4",
  "postcss": "^8.4.47"
}
```

### Containerization
- Docker & Docker Compose untuk deployment

### Database
- MySQL 8.0+ (primary)
- Support external database connections

---

## Struktur Direktori Lengkap

### Root Level
```
dashboard_dinamis/
├── app/                          # Application Core
├── bootstrap/                    # Framework bootstrap
├── config/                       # Configuration files
├── database/                     # Migrations, seeders, factories
├── docs/                         # Documentation
├── public/                       # Web root & assets
├── resources/                    # Views & frontend resources
├── routes/                       # Route definitions
├── storage/                      # Logs, cache, uploads
├── tests/                        # Test suite
├── .env.example                  # Environment template
├── .editorconfig                 # Editor settings
├── .gitignore                    # Git ignore rules
├── .gitattributes               # Git attributes
├── composer.json                # PHP dependencies
├── composer.lock                # Locked PHP versions
├── package.json                 # Node dependencies
├── package-lock.json            # Locked Node versions
├── dockerfile                   # Docker image
├── docker-compose.yml           # Docker compose config
├── tailwind.config.js           # Tailwind configuration
├── vite.config.js              # Vite build config
├── phpunit.xml                  # PHPUnit configuration
└── README.md                    # Project README
```

### `/app` - Application Core

#### `/app/Console/Commands`
- `CreateAdminUser.php` - CLI command untuk membuat admin
- `DebugPermissions.php` - Debug permission system
- `ExportDynamicTablesCsv.php` - Export tabel ke CSV
- `UpdateRoleSlugs.php` - Update role slugs

#### `/app/Domains/DataEngine`
Core engine untuk data generation:
- `BatchProcessor.php` - Proses bulk operations
- `PatternAnalyzer.php` - Analisis pola data
- `ValueGenerator.php` - Generate values berdasarkan pola

#### `/app/Http/Controllers`
```
Controllers/
├── Controller.php                    # Base controller
├── DashboardController.php          # CRUD untuk dynamic tables
├── DynamicMenuController.php        # Menu management
├── DynamicTableController.php       # Table management
├── UserController.php               # User management
├── RolesController.php              # Role management
├── DataGeneratorController.php      # Data generation UI
├── SemiManualDataController.php     # Semi-manual seeding
├── ApiManagementController.php      # API endpoints
├── PasswordChangeVerificationController.php
├── RoleChangeVerificationController.php
├── Api/
│   ├── BaseDynamicController.php   # Universal API controller
│   └── CsvExportController.php     # CSV export endpoint
├── auth/
│   ├── LoginRegisterController.php
│   └── TwoFactorController.php
└── Settings/
    ├── DatabaseConnectionController.php
    ├── DatabaseBackupController.php
    └── DatabaseImportController.php
```

#### `/app/Http/Middleware`
- `ApiGuardMiddleware.php` - API access control
- `ApiIpRestriction.php` - IP-based restrictions
- `CheckPermission.php` - Permission verification

#### `/app/Http/Requests`
Form request validations:
- `StoreDynamicTableRequest.php`
- `UpdateDynamicTableRequest.php`
- `StoreTableColumnRequest.php`
- `UpdateTableColumnRequest.php`
- `StoreTableDataRequest.php`
- `UpdateTableDataRequest.php`
- `StoreUserRequest.php`
- `UpdateUserRequest.php`
- `StoreRoleRequest.php`
- `StoreMenuRequest.php`
- `StoreMenuItemRequest.php`
- `StoreApiEndpointRequest.php`
- Dan lebih banyak lagi...

#### `/app/Http/Resources`
- `DynamicResource.php` - API response formatting

#### `/app/Http/ViewComposers`
- `MenuComposer.php` - Dynamic menu composer untuk views

#### `/app/Models`
Eloquent models:
- `User.php` - User model dengan 2FA support
- `Roles.php` - Role definitions
- `Permission.php` - Permission matrix
- `Action.php` - CRUD actions
- `DynamicTable.php` - Dynamic table definitions
- `TableColumn.php` - Column specifications
- `DynamicMenu.php` - Menu structure
- `DynamicMenuItem.php` - Menu items
- `DatabaseConnection.php` - External DB connections
- `ApiEndpoint.php` - API endpoints
- `ApiAccessLog.php` - API access logging
- `ApiRateLimit.php` - Rate limiting
- `DataImport.php` - Data import tracking
- `BackupSchedule.php` - Backup scheduling
- `BackupMetadata.php` - Backup metadata
- `BackupRestoreHistory.php` - Restore history

#### `/app/Services`
Business logic layer:
- `DashboardService.php` - Dashboard operations
- `DynamicTableService.php` - Table management
- `DynamicDataService.php` - Data operations
- `TableDataService.php` - Table data handling
- `RoleService.php` - Role management
- `UserService.php` - User management
- `PermissionService.php` - Permission handling
- `CsvExportService.php` - CSV export logic
- `FileUploadService.php` - File upload handling
- `DataGeneratorService.php` - Data generation
- `SemiManualDataService.php` - Semi-manual seeding
- `ApiEndpointService.php` - API management
- `NavigationService.php` - Navigation logic
- `SchemaManagerService.php` - Database schema operations
- `CacheService.php` - Caching logic
- `DatabaseBackupService.php` - Backup operations
- `DatabaseImportService.php` - Import operations
- `BackupScheduleService.php` - Backup scheduling

#### `/app/Traits`
- `DynamicApiTrait.php` - API filtering & sorting
- `ApiResponse.php` - Response formatting
- `ValidatesTableNames.php` - Table name validation

### `/config` - Configuration Files
- `app.php` - Application settings
- `auth.php` - Authentication settings
- `cache.php` - Cache configuration
- `database.php` - Database connections
- `dynamic_tables.php` - Dynamic tables settings
- `filesystems.php` - File system configuration
- `logging.php` - Logging settings
- `mail.php` - Mail configuration
- `queue.php` - Queue configuration
- `roles.php` - Roles system settings
- `sanctum.php` - API authentication
- `services.php` - External services
- `session.php` - Session configuration

### `/database` - Database Layer

#### `/database/migrations` (24+ migrations)
```
migrations/
├── 0001_01_01_000000_create_roles_table.php
├── 0001_01_01_000001_create_users_table.php
├── 0001_01_01_000002_create_cache_table.php
├── 2025_09_01_000000_create_database_connections_table.php
├── 2025_09_08_133707_create_actions_table.php
├── 2025_09_14_072246_create_dynamic_menus_table.php
├── 2025_09_14_072303_create_dynamic_menu_items_table.php
├── 2025_09_14_072314_create_dynamic_tables_table.php
├── 2025_09_14_072339_create_table_columns_table.php
├── 2025_09_25_105535_create_permissions_table.php
├── 2025_09_29_115107_create_personal_access_tokens_table.php
├── 2025_10_01_000000_create_api_tokens_table.php
├── 2025_10_05_122431_create_api_endpoints_table.php
├── 2025_10_05_122925_create_api_access_logs_table.php
├── 2025_10_05_123258_create_api_rate_limits_table.php
├── 2026_02_13_102200_create_backup_metadata_table.php
├── 2026_02_13_102300_create_backup_restore_histories_table.php
├── 2026_02_13_102400_create_backup_schedules_table.php
├── 2026_02_13_102500_create_data_imports_table.php
├── 2026_02_14_100004_add_options_to_dynamic_tables_table.php
└── 2026_02_14_104700_add_slug_to_roles_table.php
```

#### `/database/factories`
- `UserFactory.php` - User data generation
- `ApiEndpointFactory.php` - API endpoint generation
- `ApiAccessLogFactory.php` - API log generation

#### `/database/seeders`
- `DatabaseSeeder.php` - Main seeder
- `ActionSeeder.php` - Seed CRUD actions
- `ApiSeeder.php` - Seed API endpoints
- `DemoDynamicDataSeeder.php` - Demo data

### `/public` - Web Root & Assets

#### Static Assets
```
public/
├── index.php                         # Laravel entry point
├── .htaccess                         # Apache rewrite rules
├── robots.txt
└── assets/
    ├── dashboard/
    │   ├── css/
    │   │   └── stylie.css           # Dashboard styles (3,890+ lines)
    │   └── js/
    │       ├── script.js            # Main functionality
    │       ├── action-dropdown.js   # Action menu
    │       ├── toast.js             # Notifications
    │       ├── stats-updater.js     # Real-time stats
    │       └── simple-dropdown.js   # Dropdowns
    ├── auth/
    │   └── css/stylie.css           # Auth styles
    └── hamepage/
        └── css/style.css            # Homepage styles
```

### `/resources` - Frontend Resources

#### `/resources/views` - Blade Templates
```
views/
├── auth/
│   ├── login.blade.php              # Login page
│   ├── 2fa_setup.blade.php          # 2FA setup
│   └── 2fa_verify.blade.php         # 2FA verification
├── dashboard/
│   ├── index.blade.php              # Dashboard home
│   ├── analytics.blade.php          # Analytics page
│   ├── table.blade.php              # Main table display
│   ├── print.blade.php              # Print view
│   ├── user/
│   │   ├── user.blade.php           # User list
│   │   ├── create.blade.php         # Create user
│   │   ├── edit.blade.php           # Edit user
│   │   ├── updatepassword.blade.php # Change password
│   │   ├── verify-password-change.blade.php
│   │   └── verify-role-change.blade.php
│   └── role/
│       ├── roles.blade.php          # Roles list
│       ├── create.blade.php         # Create role
│       └── edit.blade.php           # Edit role
├── settings/
│   ├── api/
│   │   ├── index.blade.php          # API endpoints
│   │   ├── create.blade.php         # Create endpoint
│   │   ├── edit.blade.php           # Edit endpoint
│   │   └── show.blade.php           # View endpoint
│   ├── backup/
│   │   ├── index.blade.php          # Backup list
│   │   ├── show.blade.php           # Backup details
│   │   ├── schedules.blade.php      # Schedules
│   │   ├── schedule-form.blade.php  # Schedule form
│   │   └── selective.blade.php      # Selective backup
│   ├── database/
│   │   ├── index.blade.php          # DB connections
│   │   ├── create.blade.php         # Create connection
│   │   ├── edit.blade.php           # Edit connection
│   │   ├── import.blade.php         # Import page
│   │   └── import-details.blade.php # Import details
│   ├── data-generator/
│   │   └── index.blade.php          # Data generator
│   ├── dynamic-menus/
│   │   ├── index.blade.php          # Menus list
│   │   ├── create.blade.php         # Create menu
│   │   ├── edit.blade.php           # Edit menu
│   │   └── items.blade.php          # Menu items
│   ├── dynamic-tables/
│   │   ├── index.blade.php          # Tables list
│   │   ├── create.blade.php         # Create table
│   │   ├── edit.blade.php           # Edit table
│   │   └── columns.blade.php        # Manage columns
│   └── semi-manual-generator*.blade.php  # Semi-manual
├── partials/
│   ├── header.blade.php
│   ├── footer.blade.php
│   ├── sidebar.blade.php            # Dynamic navigation
│   └── table/
│       ├── _headers.blade.php       # Table headers
│       ├── _body.blade.php          # Table body
│       ├── _styles.blade.php        # Table styles
│       ├── _scripts.blade.php       # Table scripts
│       ├── _add_modal.blade.php     # Add modal
│       ├── _edit_modal.blade.php    # Edit modal
│       ├── _alerts.blade.php        # Alerts
│       ├── _filters.blade.php       # Filters
│       ├── _pagination.blade.php    # Pagination
│       ├── _bulk_actions.blade.php  # Bulk actions
│       ├── _image_modal.blade.php   # Image modal
│       └── _generate_modal.blade.php# Generation modal
├── layouts/
│   └── app.blade.php                # Main layout
└── welcome.blade.php                # Welcome page
```

### `/routes` - Route Definitions
- `web.php` - Web application routes
- `api.php` - RESTful API routes
- `console.php` - Artisan commands

### `/storage` - Application Storage
- `app/` - File uploads
- `logs/` - Application logs
- `framework/` - Cache & views

---

## Fitur Utama

### 1. Dynamic Table Management
Buat dan kelola tabel database tanpa SQL:
- ✅ Buat tabel dengan UI
- ✅ Tambah/edit/hapus kolom
- ✅ Definisikan tipe data (text, number, date, email, dsb)
- ✅ Set validasi kolom
- ✅ Kelola indexes & constraints

### 2. Dynamic Menus
Bangun navigasi custom:
- ✅ Buat menu hierarchies
- ✅ Link ke pages atau URL
- ✅ Control visibility dengan permissions
- ✅ Drag-and-drop ordering
- ✅ Icon support

### 3. Role-Based Access Control (RBAC)
Kontrol akses berbasis peran:
- ✅ Definisikan roles (Admin, User, Manager, dsb)
- ✅ Assign permissions per role
- ✅ Permission matrix (Menu × Action)
- ✅ Fine-grained permission checking
- ✅ Default actions: Create, Read, Update, Delete

### 4. RESTful API
Auto-generate API endpoints:
- ✅ GET /api/v1/{table} - List semua records
- ✅ GET /api/v1/{table}/{id} - Get single record
- ✅ POST /api/v1/{table} - Create record
- ✅ PUT /api/v1/{table}/{id} - Update record
- ✅ DELETE /api/v1/{table}/{id} - Delete record
- ✅ Advanced filtering & searching
- ✅ Sorting & pagination
- ✅ Rate limiting & IP restrictions

### 5. Smart Data Generation
Generate data cerdas:
- ✅ Pattern detection otomatis
- ✅ Berdasarkan kolom yang existing
- ✅ Support berbagai tipe data
- ✅ Customizable templates
- ✅ Bulk generation

### 6. User Management
Kelola pengguna:
- ✅ Create/edit/delete users
- ✅ Assign roles & permissions
- ✅ Two-Factor Authentication (Google Authenticator)
- ✅ Password change verification
- ✅ Role change verification

### 7. File Management
Upload & manage files:
- ✅ Image upload dengan preview
- ✅ File type validation
- ✅ Storage management
- ✅ Automatic resizing
- ✅ Download functionality

### 8. Database Backup & Restore
Kelola backups:
- ✅ Full database backups
- ✅ Selective table backups
- ✅ Scheduled backups
- ✅ Restore dari backup
- ✅ Backup history tracking

### 9. Data Import
Import dari berbagai format:
- ✅ SQL imports
- ✅ CSV imports
- ✅ JSON imports
- ✅ Excel imports (.xlsx)
- ✅ Validation & error reporting

### 10. CSV Export
Export table data:
- ✅ Export all records
- ✅ Export filtered results
- ✅ Customizable columns
- ✅ Bulk export

### 11. API Management
Manage API endpoints:
- ✅ Create custom API endpoints
- ✅ Configure rate limiting
- ✅ IP whitelisting/blacklisting
- ✅ Access logging
- ✅ Performance monitoring

### 12. Analytics Dashboard
Dashboard dengan stats:
- ✅ Real-time statistics
- ✅ Table size information
- ✅ Record count monitoring
- ✅ System health overview

---

## Arsitektur Sistem

### Architectural Pattern: Layered Architecture

```
┌─────────────────────────────────────┐
│    Presentation Layer (Views)       │
│  - Blade Templates                  │
│  - Bootstrap Components             │
│  - Tailwind CSS Styling             │
└──────────────┬──────────────────────┘
               │
┌──────────────▼──────────────────────┐
│    Controller Layer                 │
│  - Request handling                 │
│  - Response formatting              │
│  - Validation                       │
└──────────────┬──────────────────────┘
               │
┌──────────────▼──────────────────────┐
│    Service Layer                    │
│  - Business logic                   │
│  - Data processing                  │
│  - Complex operations               │
└──────────────┬──────────────────────┘
               │
┌──────────────▼──────────────────────┐
│    Repository/Model Layer           │
│  - Eloquent ORM                     │
│  - Database operations              │
│  - Data persistence                 │
└──────────────┬──────────────────────┘
               │
┌──────────────▼──────────────────────┐
│    Database Layer                   │
│  - MySQL / External DBs             │
│  - Migrations & Schema              │
└─────────────────────────────────────┘
```

### Key Architectural Decisions

1. **Layered Architecture** - Separation of concerns
2. **Service Layer** - Complex business logic separated from controllers
3. **Eloquent ORM** - Database abstraction
4. **Middleware** - Request/response processing
5. **Trait-based Code Sharing** - Reusable functionality
6. **Configuration-Driven** - Minimal hardcoding

---

## Database Schema

### Core Tables

#### `roles`
```sql
- id (Primary Key)
- name (string)
- slug (string)
- description (text)
- created_at, updated_at
```

#### `users`
```sql
- id (Primary Key)
- name (string)
- email (string, unique)
- password (hashed)
- role_id (Foreign Key → roles)
- two_factor_secret (nullable)
- is_verified (boolean)
- created_at, updated_at
```

#### `permissions`
```sql
- id (Primary Key)
- menu_id (Foreign Key → dynamic_menus)
- action_id (Foreign Key → actions)
- role_id (Foreign Key → roles)
- created_at, updated_at
```

#### `actions`
```sql
- id (Primary Key)
- name (string) - create, read, update, delete
- slug (string)
- created_at, updated_at
```

#### `dynamic_tables`
```sql
- id (Primary Key)
- name (string)
- singular_name (string)
- description (text, nullable)
- icon (string, nullable)
- menu_id (Foreign Key → dynamic_menus, nullable)
- created_at, updated_at
```

#### `table_columns`
```sql
- id (Primary Key)
- dynamic_table_id (Foreign Key → dynamic_tables)
- name (string)
- label (string)
- type (string) - text, number, date, email, etc
- nullable (boolean)
- unique (boolean)
- searchable (boolean)
- filterable (boolean)
- created_at, updated_at
```

#### `dynamic_menus`
```sql
- id (Primary Key)
- name (string)
- icon (string, nullable)
- url (string, nullable)
- parent_id (Foreign Key → dynamic_menus, nullable)
- order (integer)
- is_active (boolean)
- created_at, updated_at
```

#### `dynamic_menu_items`
```sql
- id (Primary Key)
- dynamic_menu_id (Foreign Key → dynamic_menus)
- name (string)
- url (string)
- icon (string, nullable)
- order (integer)
- is_active (boolean)
- created_at, updated_at
```

#### `api_endpoints`
```sql
- id (Primary Key)
- name (string)
- url (string)
- method (string) - GET, POST, PUT, DELETE
- table_id (Foreign Key → dynamic_tables, nullable)
- rate_limit (integer)
- is_active (boolean)
- created_at, updated_at
```

#### `api_access_logs`
```sql
- id (Primary Key)
- endpoint_id (Foreign Key → api_endpoints)
- ip_address (string)
- user_id (Foreign Key → users, nullable)
- method (string)
- status_code (integer)
- response_time (integer)
- created_at
```

#### `api_rate_limits`
```sql
- id (Primary Key)
- endpoint_id (Foreign Key → api_endpoints)
- ip_address (string)
- requests_count (integer)
- window_start (timestamp)
- created_at
```

#### `backup_schedules`
```sql
- id (Primary Key)
- name (string)
- frequency (string) - daily, weekly, monthly
- day_of_week (integer, nullable)
- time (time)
- tables (json, nullable)
- is_active (boolean)
- last_run (timestamp, nullable)
- created_at, updated_at
```

#### `backup_metadata`
```sql
- id (Primary Key)
- filename (string)
- size (integer)
- table_count (integer)
- record_count (integer)
- backup_type (string)
- created_at
```

#### `backup_restore_histories`
```sql
- id (Primary Key)
- backup_id (Foreign Key → backup_metadata)
- restored_by (Foreign Key → users)
- restored_at (timestamp)
```

#### `data_imports`
```sql
- id (Primary Key)
- imported_by (Foreign Key → users)
- table_name (string)
- file_path (string)
- format (string)
- records_imported (integer)
- errors (json, nullable)
- status (string)
- created_at
```

---

## Panduan Setup & Instalasi

### Prerequisites
- PHP 8.2+
- Composer
- Node.js & npm
- MySQL 8.0+
- Git

### Step 1: Clone Repository
```bash
git clone <repository-url>
cd dashboard_dinamis
```

### Step 2: Setup Environment
```bash
cp .env.example .env
php artisan key:generate
```

### Step 3: Configure Database
Edit `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=dashboard_dinamis
DB_USERNAME=root
DB_PASSWORD=
```

### Step 4: Install Dependencies
```bash
composer install
npm install
```

### Step 5: Run Migrations & Seeders
```bash
php artisan migrate
php artisan db:seed
```

### Step 6: Build Assets
```bash
npm run build
```

### Step 7: Start Development Server
```bash
composer run dev
```

This runs:
- Laravel dev server (port 8000)
- Queue listener
- Pail logs
- Vite dev server

### Step 8: Access Application
```
URL: http://localhost:8000
Username: admin
Password: admin123
```

### Docker Setup (Alternative)
```bash
docker-compose up -d
docker-compose exec app php artisan migrate
docker-compose exec app php artisan db:seed
```

---

## Panduan Penggunaan

### 1. Login & 2FA Setup
1. Navigate ke `http://localhost:8000/login`
2. Login dengan credentials
3. Setup 2FA jika required:
   - Scan QR code dengan Google Authenticator
   - Enter 6-digit code

### 2. Create Dynamic Table
1. Go to Settings → Dynamic Tables
2. Click "Create New Table"
3. Enter table details:
   - Name (e.g., "products")
   - Singular name (e.g., "product")
   - Description
   - Icon (optional)
4. Click "Create"

### 3. Add Table Columns
1. Go to table settings
2. Click "Manage Columns"
3. Add columns:
   - Column name
   - Column label
   - Data type
   - Validation rules
4. Save

### 4. Create Role & Set Permissions
1. Go to Dashboard → Roles
2. Click "Create Role"
3. Enter role details
4. Set permissions:
   - Select menu & action
   - Click assign
5. Save

### 5. Create User & Assign Role
1. Go to Dashboard → Users
2. Click "Create User"
3. Enter user details
4. Assign role
5. Send password reset link
6. User setup 2FA

### 6. Build Dynamic Menu
1. Go to Settings → Dynamic Menus
2. Create menu structure
3. Add menu items
4. Assign permissions per role

### 7. Generate Sample Data
1. Go to Settings → Data Generator
2. Select table
3. Enter number of records
4. Configure field patterns (optional)
5. Click "Generate"

### 8. Create API Endpoint
1. Go to Settings → API Management
2. Click "Create Endpoint"
3. Configure:
   - Name
   - Method (GET, POST, PUT, DELETE)
   - Rate limiting
   - IP restrictions
4. Save

### 9. Export Data to CSV
1. On table view, select records
2. Click "Export to CSV"
3. Configure columns
4. Download

### 10. Backup Database
1. Go to Settings → Backup
2. Click "Create Backup"
3. Select tables (optional for selective backup)
4. Create

### 11. Restore from Backup
1. Go to Settings → Backup
2. Select backup
3. Click "Restore"
4. Confirm

### 12. Import Data
1. Go to Settings → Data Import
2. Upload file (SQL, CSV, JSON, Excel)
3. Map columns (if needed)
4. Click "Import"

---

## API Documentation

### Base URL
```
http://localhost:8000/api/v1
```

### Authentication
Use Sanctum tokens:
```bash
# Get token
curl -X POST http://localhost:8000/api/v1/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@example.com","password":"admin123"}'

# Use token in header
curl -H "Authorization: Bearer {token}" \
  http://localhost:8000/api/v1/products
```

### Endpoints

#### List Records
```
GET /api/v1/{table}
Query Parameters:
  - page (default: 1)
  - per_page (default: 15)
  - search (full-text search)
  - sort_by (column name)
  - sort_order (asc|desc)
  - filter_{column}=value

Example:
GET /api/v1/products?page=1&per_page=20&search=laptop&sort_by=price&sort_order=asc
```

#### Get Single Record
```
GET /api/v1/{table}/{id}
```

#### Create Record
```
POST /api/v1/{table}
Body: JSON with column values

Example:
{
  "name": "Product Name",
  "price": 100000,
  "description": "Description"
}
```

#### Update Record
```
PUT /api/v1/{table}/{id}
Body: JSON with updated values
```

#### Delete Record
```
DELETE /api/v1/{table}/{id}
```

#### Bulk Delete
```
POST /api/v1/{table}/bulk-delete
Body:
{
  "ids": [1, 2, 3]
}
```

### Response Format
```json
{
  "success": true,
  "message": "Operation successful",
  "data": {
    "id": 1,
    "name": "Product",
    "price": 100000,
    "created_at": "2024-01-01T00:00:00Z"
  },
  "meta": {
    "total": 100,
    "per_page": 15,
    "current_page": 1,
    "last_page": 7
  }
}
```

### Error Response
```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "name": ["Name is required"],
    "price": ["Price must be numeric"]
  }
}
```

---

## Security & Best Practices

### Security Features
- ✅ CSRF protection on all forms
- ✅ XSS prevention dengan proper escaping
- ✅ SQL injection prevention via ORM
- ✅ Permission-based route protection
- ✅ File upload validation
- ✅ IP-based API restrictions
- ✅ Rate limiting
- ✅ 2FA authentication
- ✅ API access logging

### Best Practices

#### 1. Password Security
```bash
# Change default credentials immediately
# Use strong passwords (min 12 chars, mixed case, numbers, symbols)
```

#### 2. Database Security
```php
// Always use parameterized queries (automatic with Eloquent)
// Never use string concatenation for SQL
User::where('email', $email)->first(); // ✅ Good
```

#### 3. API Security
```bash
# Implement rate limiting
# Enable IP restrictions for sensitive endpoints
# Use HTTPS in production
# Rotate API tokens regularly
```

#### 4. File Upload Security
```php
// Validate file types & sizes
$validated = $request->validate([
    'image' => 'image|mimes:jpeg,png,gif|max:2048'
]);
```

#### 5. RBAC Best Practices
```php
// Check permissions before operations
if (!auth()->user()->can('edit', $table)) {
    abort(403, 'Unauthorized');
}
```

#### 6. Backup Security
```bash
# Store backups securely (encrypted or restricted access)
# Test restore procedures regularly
# Keep multiple backup versions
# Document restore procedures
```

#### 7. Logging & Monitoring
```php
// Log important actions
Log::info('User updated', ['user_id' => $user->id]);

// Monitor API access
ApiAccessLog::create([...]);
```

---

## Troubleshooting

### Common Issues & Solutions

#### 1. "SQLSTATE[HY000]: General error"
**Problem**: Database connection issue

**Solution**:
```bash
# Check .env database credentials
php artisan config:clear
php artisan cache:clear
php artisan migrate:refresh
```

#### 2. "Class not found" Error
**Problem**: Autoloader issue

**Solution**:
```bash
composer dump-autoload
```

#### 3. Permission Denied on Upload
**Problem**: Storage directory permissions

**Solution**:
```bash
chmod -R 775 storage
chmod -R 775 bootstrap/cache
```

#### 4. Vite Assets Not Loading
**Problem**: Frontend build issue

**Solution**:
```bash
npm run build
# or for development
npm run dev
```

#### 5. 2FA Not Working
**Problem**: TOTP secret issue

**Solution**:
```bash
php artisan tinker
# Find user and clear 2FA
$user = User::find(1);
$user->two_factor_secret = null;
$user->save();
```

#### 6. API Returns 401 Unauthorized
**Problem**: Token expired or invalid

**Solution**:
```bash
# Generate new token via login endpoint
# Or refresh token using refresh endpoint
```

#### 7. Large Data Import Fails
**Problem**: Timeout or memory limit

**Solution**:
```bash
# Increase in .env or php.ini
PHP_MEMORY_LIMIT=2G
MAX_EXECUTION_TIME=300

# Or use chunked import
php artisan import:data --chunk=1000
```

#### 8. Backup Restore Takes Too Long
**Problem**: Large database backup

**Solution**:
```bash
# Use selective backup for specific tables
# Schedule backups during low-traffic hours
# Consider compression
```

### Getting Help

1. **Check Logs**:
   ```bash
   tail -f storage/logs/laravel.log
   ```

2. **Debug Mode**:
   ```env
   APP_DEBUG=true
   ```

3. **Database Debugging**:
   ```bash
   php artisan tinker
   # Interactive PHP shell
   ```

4. **API Testing**:
   Use Postman or curl for API testing

---

## Development Commands

### Useful Artisan Commands
```bash
# Create migration
php artisan make:migration create_table_name

# Create model
php artisan make:model ModelName -m

# Create controller
php artisan make:controller ControllerName

# Create middleware
php artisan make:middleware MiddlewareName

# Clear cache
php artisan cache:clear
php artisan config:clear
php artisan view:clear

# Database commands
php artisan migrate
php artisan migrate:rollback
php artisan db:seed
php artisan tinker
```

### Git Workflow
```bash
# Create feature branch
git checkout -b feature/feature-name

# Make changes and commit
git add .
git commit -m "feat: add feature description"

# Push branch
git push origin feature/feature-name

# Create pull request
# After review & approval:
git checkout main
git merge feature/feature-name
git push origin main
```

---

## Additional Resources

### Documentation Files
- `PROJECT_SYSTEM_DOCUMENTATION.md` - Architecture & design
- `USER_MANUAL.md` - User guide
- `INSTALLATION.md` - Setup instructions
- `DATA_TYPES_GUIDE.md` - Supported data types
- `BEST_PRACTICES_DYNAMIC_API.md` - API usage
- `BACKUP_IMPORT_GUIDE.md` - Backup & restore
- `PANDUAN_PENGGUNA.md` - Indonesian user guide

### External Resources
- [Laravel Documentation](https://laravel.com/docs)
- [Sanctum API Documentation](https://laravel.com/docs/sanctum)
- [Tailwind CSS](https://tailwindcss.com)
- [MySQL Documentation](https://dev.mysql.com/doc/)

---

## Version History

### v1.1.0 (Current)
- ✅ Complete system stabilization
- ✅ All features implemented
- ✅ Production-ready

### v1.0.0
- ✅ Initial release
- ✅ Core features

---

## Support & Maintenance

**Last Updated**: March 2, 2026

For support or issues:
1. Check documentation first
2. Review error logs
3. Check GitHub issues
4. Contact development team

---

## License

MIT License - See LICENSE file for details

---

*Dokumentasi ini adalah referensi lengkap untuk Dashboard Dinamis v1.1.0. Untuk pertanyaan atau pembaruan, silakan hubungi tim development.*
