# 🚀 MIGRATION EXECUTION GUIDE
## Step-by-Step Implementation Guide

**Phase**: 1 - Foundation  
**Status**: Ready to Execute  
**Est. Time**: 2-4 hours  
**Risk Level**: Low (with backups)

---

## ⚠️ BEFORE YOU START

### 1. **BACKUP YOUR DATABASE**
```bash
# Full backup
mysqldump -u root -p dashboard_dinamis > backup-$(date +%Y%m%d-%H%M%S).sql

# Verify backup exists
ls -lh backup-*.sql

# Recommended: Also backup files
tar -czf backup-project-$(date +%Y%m%d-%H%M%S).tar.gz .
```

### 2. **VERIFY ENVIRONMENT**
```bash
# Check Laravel version (should be 11+)
php artisan --version

# Check PHP version (should be 8.2+)
php --version

# Check database connection
php artisan tinker
>>> DB::connection()->getPdo();
# Should return PDO object without error
```

### 3. **PULL LATEST CODE**
All files have been created. Make sure you have:
```bash
git status
# Should show new files in app/, database/migrations/
```

---

## 📋 EXECUTION STEPS

### STEP 1: Run Migrations (15 minutes)

```bash
# 1.1: Check migration status
php artisan migrate:status

# Expected output:
# 2026_03_02_000001... create_companies_table ...................... Pending
# 2026_03_02_000002... modify_users_for_multi_tenancy .............. Pending
# 2026_03_02_000003... add_company_id_to_tenant_tables ............. Pending
# 2026_03_02_000004... create_audit_logs_table ..................... Pending

# 1.2: Run migrations
php artisan migrate

# Expected output:
# Migrating: 2026_03_02_000001_create_companies_table
# Migrated:  2026_03_02_000001_create_companies_table (xxx ms)
# ...
# Migration table created successfully.

# 1.3: Verify migrations ran
php artisan migrate:status

# Expected: All should show "Ran"
```

### STEP 2: Verify Database Changes (10 minutes)

```bash
# 2.1: Check tables created
php artisan tinker

# 2.2: In tinker, run:
>>> Schema::getTables();
# Should include: companies, audit_logs

>>> Schema::getColumns('users');
# Should include: company_id, role_in_company, is_active, activated_at

>>> Schema::getColumns('dynamic_tables');
# Should include: company_id

# 2.3: Exit tinker
>>> exit
```

### STEP 3: Run Migration Seeder (10 minutes)

```bash
# 3.1: Create seeder
php artisan make:seeder MigrateToMultiTenancy

# 3.2: Add this code to database/seeders/MigrateToMultiTenancy.php:
```

Copy this into the seeder file:

```php
<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use App\Models\DynamicTable;
use App\Models\Permission;
use App\Models\DynamicMenu;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MigrateToMultiTenancy extends Seeder {
    public function run(): void {
        DB::transaction(function () {
            // Get first admin user (will be company owner)
            $owner = User::whereNull('company_id')->first();
            
            if (!$owner) {
                $this->command->error('No users found to migrate');
                return;
            }

            // Create default company
            $company = Company::create([
                'name' => 'Default Organization',
                'slug' => 'default-org',
                'email' => $owner->email,
                'plan' => 'professional',
                'owner_id' => $owner->id,
                'user_limit' => 50,
                'table_limit' => 100,
                'api_requests_per_month' => 500000,
                'storage_limit_mb' => 10240,
                'is_active' => true,
            ]);

            $this->command->info("✅ Created company: {$company->name}");

            // Assign all users to company
            User::whereNull('company_id')->update([
                'company_id' => $company->id,
                'role_in_company' => 'admin',
                'is_active' => true,
                'activated_at' => now(),
            ]);

            $userCount = User::where('company_id', $company->id)->count();
            $this->command->info("✅ Assigned $userCount users to company");

            // Assign all records to company
            $tables = [
                'dynamic_tables',
                'table_columns',
                'dynamic_menus',
                'dynamic_menu_items',
                'permissions',
                'api_endpoints',
                'api_access_logs',
                'api_rate_limits',
                'backup_schedules',
                'backup_metadata',
                'backup_restore_histories',
                'data_imports',
                'database_connections',
            ];

            foreach ($tables as $table) {
                $updated = DB::table($table)->whereNull('company_id')->update([
                    'company_id' => $company->id
                ]);
                if ($updated > 0) {
                    $this->command->info("✅ Assigned $updated records in $table");
                }
            }

            $this->command->line('');
            $this->command->info('✅ Migration to multi-tenancy completed successfully!');
        });
    }
}
```

```bash
# 3.3: Run seeder
php artisan db:seed --class=MigrateToMultiTenancy

# Expected output:
# ✅ Created company: Default Organization
# ✅ Assigned X users to company
# ✅ Assigned X records in dynamic_tables
# ... (for each table)
# ✅ Migration to multi-tenancy completed successfully!
```

### STEP 4: Verify Data Migration (10 minutes)

```bash
php artisan tinker

# 4.1: Check company created
>>> Company::count(); 
# Should be: 1

>>> $company = Company::first();
>>> $company->name;
# Should be: Default Organization

# 4.2: Check users assigned
>>> $company->users()->count();
# Should show count of your users

# 4.3: Check tables assigned
>>> $company->dynamicTables()->count();
# Should show count of your dynamic tables

# 4.4: Check permissions assigned
>>> $company->permissions()->count();
# Should show count of your permissions

# 4.5: Exit
>>> exit
```

### STEP 5: Register Middleware (10 minutes)

Edit `bootstrap/app.php`:

**IMPORTANT**: Cari file `bootstrap/app.php` dan temukan section `withMiddleware(function (Middleware $middleware) {`

Kemudian add dua baris ini di dalam function tersebut:

```php
$middleware->appendToGroup('web', \App\Http\Middleware\SetCompanyContext::class);
$middleware->appendToGroup('api', \App\Http\Middleware\SetCompanyContext::class);
```

**Complete example** (jika Anda belum ada withMiddleware section):

```php
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // ADD THESE TWO LINES:
        $middleware->appendToGroup('web', \App\Http\Middleware\SetCompanyContext::class);
        $middleware->appendToGroup('api', \App\Http\Middleware\SetCompanyContext::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })
    ->create();
```

**Note**: Jangan kurangi atau ubah code yang sudah ada, hanya tambahkan 2 baris middleware registration saja!

### STEP 6: Test the Application (20 minutes)

```bash
# 6.1: Clear cache
php artisan cache:clear
php artisan config:clear
php artisan view:clear

# 6.2: Start the app
php artisan serve

# 6.3: In browser, visit http://localhost:8000

# 6.4: Log in with your credentials

# 6.5: Verify:
# - App loads without errors
# - User is logged in
# - Dashboard displays
# - Create a record
# - Verify audit log created

# 6.6: Check audit logs
php artisan tinker
>>> AuditLog::latest()->first();
# Should show recent action

>>> exit
```

### STEP 7: Test Company Isolation (Optional but Recommended)

```bash
# 7.1: Create second test company (for manual testing)
php artisan tinker

>>> $user1 = User::first();
>>> $user1->company;
# Should show Default Organization

# Note: Actual multi-company testing requires creating new users
# This will be done in Phase 2 when user management is updated

>>> exit
```

---

## ✅ VERIFICATION CHECKLIST

Before considering migration complete, verify:

```bash
□ Migrations ran without errors
□ 4 new tables created (companies, audit_logs, etc)
□ All tables have company_id column (except 3 core tables)
□ Users have company_id assigned
□ All records have company_id assigned
□ Middleware registered in bootstrap/app.php
□ App loads without errors
□ Can log in
□ Dashboard displays
□ Can create records
□ Audit logs show changes
```

---

## 🔍 TROUBLESHOOTING

### Issue: Migration fails with "table not found"
**Cause**: Using existing database before migrations  
**Fix**:
```bash
# Check if table exists
php artisan migrate:status

# If some tables missing, run fresh
php artisan migrate:fresh --seed
```

### Issue: "company_id field is required"
**Cause**: Seeder didn't run correctly  
**Fix**:
```bash
# Re-run seeder
php artisan db:seed --class=MigrateToMultiTenancy
```

### Issue: "Column 'company_id' doesn't have a default value"
**Cause**: Model not using HasCompany trait  
**Fix**:
```php
// In model:
use HasCompany;

// Or manually set:
$model->company_id = auth()->user()->company_id;
$model->save();
```

### Issue: Middleware not applied
**Cause**: Middleware not registered in bootstrap/app.php  
**Fix**:
```php
// Add to bootstrap/app.php withMiddleware:
$middleware->appendToGroup('web', \App\Http\Middleware\SetCompanyContext::class);
$middleware->appendToGroup('api', \App\Http\Middleware\SetCompanyContext::class);
```

### Issue: Tests fail after migration
**Cause**: Tests need to create company for auth users  
**Fix**:
```php
// In test setUp:
$company = Company::factory()->create();
$user = User::factory()->create(['company_id' => $company->id]);
$this->actingAs($user);
```

---

## 📊 ROLLBACK PLAN

If something goes wrong:

```bash
# 1. Stop the application
sudo systemctl stop laravel

# 2. Restore database from backup
mysql -u root -p dashboard_dinamis < backup-YYYYMMDD-HHMMSS.sql

# 3. Revert code changes
git revert <latest-commit>

# 4. Restart application
sudo systemctl start laravel

# 5. Verify
curl http://localhost:8000/
```

---

## 🎯 NEXT IMMEDIATE TASKS

After migration is complete:

1. **Integrate SecureApiAuthorizationService** (2 hours)
   - Edit BaseDynamicController
   - Inject SecureApiAuthorizationService
   - Replace authorization checks
   - Add company_id filters to queries

2. **Add Soft Deletes** (1 hour)
   - Add trait to DynamicTable, User, Company, etc
   - Create migration with softDeletes()
   - Run migration

3. **Test Multi-Company Isolation** (1 hour)
   - Create second test company
   - Create user in second company
   - Verify Company A user can't access Company B data
   - Write tests

4. **Integration Testing** (2 hours)
   - Test API endpoints
   - Test UI operations
   - Test audit logging
   - Test permission checking

---

## 📞 GETTING HELP

If you encounter issues:

1. Check `IMPLEMENTATION_UPDATES.md` for detailed explanations
2. Check `COMPREHENSIVE_ARCHITECTURE_REVIEW.md` for design decisions
3. Run `php artisan tinker` to inspect database state
4. Check logs: `tail -f storage/logs/laravel.log`
5. Review migrations: `php artisan migrate:status`

---

**You're ready to execute! Start with STEP 1: Run Migrations**

