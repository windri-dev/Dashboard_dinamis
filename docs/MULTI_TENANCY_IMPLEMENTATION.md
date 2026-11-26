# 🏢 MULTI-TENANCY IMPLEMENTATION GUIDE
## Complete Step-by-Step Guide for Dashboard Dinamis

---

## 📋 TABLE OF CONTENTS
1. [Database Schema Changes](#1-database-schema-changes)
2. [Application Changes](#2-application-changes)
3. [Migration Path](#3-migration-path)
4. [Testing Strategy](#4-testing-strategy)
5. [Deployment Strategy](#5-deployment-strategy)

---

## 1. DATABASE SCHEMA CHANGES

### Step 1.1: Create Companies Table

```php
// database/migrations/2026_03_02_000001_create_companies_table.php

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            
            // Basic Info
            $table->string('name', 255);
            $table->string('slug', 255)->unique();
            $table->string('email', 255)->unique();
            
            // Custom Domain (optional)
            $table->string('domain', 255)->nullable()->unique();
            $table->string('subdomain', 255)->nullable()->unique();
            
            // Plan Information
            $table->enum('plan', ['starter', 'professional', 'enterprise'])->default('starter');
            $table->timestamp('plan_expires_at')->nullable();
            
            // Limits
            $table->integer('user_limit')->default(5);
            $table->integer('table_limit')->default(10);
            $table->integer('api_requests_per_month')->default(100000);
            $table->integer('storage_limit_mb')->default(1024);
            
            // Settings & Branding
            $table->json('settings')->nullable(); // Custom config
            $table->json('branding')->nullable(); // Logo, colors, theme
            $table->json('features')->nullable(); // Enabled features
            
            // Status
            $table->boolean('is_active')->default(true);
            $table->timestamp('suspended_at')->nullable();
            $table->text('suspension_reason')->nullable();
            
            // Metadata
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->text('description')->nullable();
            
            // Audit
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes
            $table->index('slug');
            $table->index('domain');
            $table->index('is_active');
            $table->index(['plan', 'plan_expires_at']);
        });
    }

    public function down(): void {
        Schema::dropIfExists('companies');
    }
};
```

### Step 1.2: Modify Users Table

```php
// database/migrations/2026_03_02_000002_modify_users_for_multi_tenancy.php

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $table) {
            // Add company relationship
            $table->foreignId('company_id')
                ->nullable()
                ->constrained('companies')
                ->cascadeOnDelete();
            
            // Role within company
            $table->enum('role_in_company', ['owner', 'admin', 'manager', 'user', 'viewer'])
                ->default('user');
            
            // Invite token (for onboarding)
            $table->string('invite_token', 255)->nullable()->unique();
            $table->timestamp('invite_accepted_at')->nullable();
            
            // Status
            $table->boolean('is_active')->default(true);
            $table->timestamp('activated_at')->nullable();
            
            // Mark as indexed
            $table->index(['company_id', 'is_active']);
            $table->index('invite_token');
        });
        
        // Note: Drop old role_id foreign key if exists
        // This is done in separate migration to be safe
    }

    public function down(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeignIdFor('companies');
            $table->dropColumn([
                'company_id',
                'role_in_company',
                'invite_token',
                'invite_accepted_at',
                'is_active',
                'activated_at'
            ]);
        });
    }
};
```

### Step 1.3: Add company_id to All Tenant Tables

```php
// database/migrations/2026_03_02_000003_add_company_id_to_tenant_tables.php

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        // Tables to make multi-tenant
        $tenantTables = [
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

        foreach ($tenantTables as $table) {
            if (Schema::hasTable($table)) {
                Schema::table($table, function (Blueprint $table) {
                    // Add company_id column
                    if (!Schema::hasColumn($table->getTable(), 'company_id')) {
                        $table->foreignId('company_id')
                            ->nullable()
                            ->constrained('companies')
                            ->cascadeOnDelete();
                        
                        $table->index('company_id');
                        
                        // Add composite index if id column exists
                        $table->index(['company_id', 'id']);
                    }
                });
            }
        }
    }

    public function down(): void {
        $tenantTables = [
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

        foreach ($tenantTables as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropForeignIdFor('companies');
            });
        }
    }
};
```

---

## 2. APPLICATION CHANGES

### Step 2.1: Create Company Model

```php
// app/Models/Company.php

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model {
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'email',
        'domain',
        'subdomain',
        'plan',
        'plan_expires_at',
        'user_limit',
        'table_limit',
        'api_requests_per_month',
        'storage_limit_mb',
        'settings',
        'branding',
        'features',
        'is_active',
        'suspended_at',
        'suspension_reason',
        'owner_id',
        'description'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'settings' => 'array',
        'branding' => 'array',
        'features' => 'array',
        'plan_expires_at' => 'datetime',
        'suspended_at' => 'datetime',
    ];

    // RELATIONSHIPS
    public function owner() {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function users() {
        return $this->hasMany(User::class);
    }

    public function activeUsers() {
        return $this->users()->where('is_active', true);
    }

    public function dynamicTables() {
        return $this->hasMany(DynamicTable::class);
    }

    public function menus() {
        return $this->hasMany(DynamicMenu::class);
    }

    public function permissions() {
        return $this->hasMany(Permission::class);
    }

    public function apiEndpoints() {
        return $this->hasMany(ApiEndpoint::class);
    }

    public function databaseConnections() {
        return $this->hasMany(DatabaseConnection::class);
    }

    // SCOPES
    public function scopeActive($query) {
        return $query->where('is_active', true);
    }

    public function scopeBySlug($query, $slug) {
        return $query->where('slug', $slug);
    }

    public function scopeByDomain($query, $domain) {
        return $query->where('domain', $domain)->orWhere('subdomain', $domain);
    }

    // METHODS
    /**
     * Check if company has used their limits
     */
    public function hasExceededUserLimit() {
        return $this->activeUsers()->count() >= $this->user_limit;
    }

    public function hasExceededTableLimit() {
        return $this->dynamicTables()->count() >= $this->table_limit;
    }

    public function hasExceededStorageLimit() {
        $used = $this->calculateStorageUsed();
        return $used >= ($this->storage_limit_mb * 1024 * 1024);
    }

    /**
     * Check if plan is still active
     */
    public function isPlanActive() {
        if (!$this->plan_expires_at) {
            return true;
        }
        return now() < $this->plan_expires_at;
    }

    /**
     * Suspend company (no access)
     */
    public function suspend($reason) {
        $this->update([
            'is_active' => false,
            'suspended_at' => now(),
            'suspension_reason' => $reason
        ]);
    }

    /**
     * Unsuspend company
     */
    public function unsuspend() {
        $this->update([
            'is_active' => true,
            'suspended_at' => null,
            'suspension_reason' => null
        ]);
    }

    private function calculateStorageUsed() {
        // Calculate from backups, exports, uploads, etc
        // TODO: Implement storage calculation
        return 0;
    }
}
```

### Step 2.2: Create HasCompany Trait

```php
// app/Traits/HasCompany.php

<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Trait HasCompany
 * 
 * Automatically scopes all queries to current company
 * Add to all models that belong to a specific company
 * 
 * Usage:
 *   class DynamicTable extends Model {
 *       use HasCompany;
 *   }
 */
trait HasCompany {
    /**
     * Boot the trait
     */
    protected static function bootHasCompany() {
        // Add global scope to filter by company_id
        static::addGlobalScope('company', function (Builder $builder) {
            if (Auth::check() && Auth::user()->company_id) {
                $builder->where(
                    $builder->getModel()->getTable() . '.company_id',
                    Auth::user()->company_id
                );
            }
        });

        // Automatically set company_id on create
        static::creating(function (Model $model) {
            if (Auth::check() && !$model->company_id) {
                $model->company_id = Auth::user()->company_id;
            }
        });
    }

    /**
     * Query records without company filter (for admin/debugging)
     */
    public function scopeAllCompanies(Builder $query) {
        return $query->withoutGlobalScope('company');
    }

    /**
     * Query records for specific company
     */
    public function scopeForCompany(Builder $query, $companyId) {
        return $query->withoutGlobalScope('company')->where(
            $query->getModel()->getTable() . '.company_id',
            $companyId
        );
    }

    /**
     * Scope to ensure model belongs to authenticated user's company
     */
    public function scopeOfCurrentCompany(Builder $query) {
        if (!Auth::check()) {
            return $query->whereNull('company_id');
        }

        return $query->withoutGlobalScope('company')->where(
            $query->getModel()->getTable() . '.company_id',
            Auth::user()->company_id
        );
    }
}
```

### Step 2.3: Update Models to Use Trait

```php
// app/Models/DynamicTable.php
use App\Traits\HasCompany;

class DynamicTable extends Model {
    use HasCompany;
    
    protected $fillable = [
        'company_id',  // Add this
        'name',
        'table_name',
        // ... rest of fields
    ];

    public function company() {
        return $this->belongsTo(Company::class);
    }
}

// app/Models/Permission.php
use App\Traits\HasCompany;

class Permission extends Model {
    use HasCompany;
    
    protected $fillable = [
        'company_id',  // Add this
        'role_id',
        'menu_id',
        'action_id'
    ];

    public function company() {
        return $this->belongsTo(Company::class);
    }
}

// app/Models/ApiEndpoint.php
use App\Traits\HasCompany;

class ApiEndpoint extends Model {
    use HasCompany;
    
    protected $fillable = [
        'company_id',  // Add this
        'name',
        'url',
        'method',
        // ... rest
    ];

    public function company() {
        return $this->belongsTo(Company::class);
    }
}

// Apply to ALL tenant-scoped models:
// - DynamicMenu
// - TableColumn
// - User (optional, for filtering users by company)
// - ApiAccessLog
// - BackupSchedule
// - etc.
```

### Step 2.4: Create Company Middleware

```php
// app/Http/Middleware/SetCompanyContext.php

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetCompanyContext {
    /**
     * Set company context from authenticated user
     */
    public function handle(Request $request, Closure $next) {
        if (auth()->check()) {
            $user = auth()->user();
            
            // Verify user's company is active
            if ($user->company && !$user->company->is_active) {
                auth()->logout();
                return redirect('/')
                    ->with('error', 'Your company account has been suspended.');
            }

            // Set company in container for use throughout request
            app()->bind('current_company', fn() => $user->company);
            app()->bind('company_id', fn() => $user->company_id);

            // Share with views
            view()->share('currentCompany', $user->company);
            view()->share('isCompanyOwner', $user->role_in_company === 'owner');
            view()->share('isCompanyAdmin', in_array($user->role_in_company, ['owner', 'admin']));
        }

        return $next($request);
    }
}

// Register in app/Http/Kernel.php
protected $middleware = [
    // ... other middleware
    \App\Http\Middleware\SetCompanyContext::class,
];
```

### Step 2.5: Create Authorization Traits

```php
// app/Traits/HasCompanyAuthorization.php

<?php

namespace App\Traits;

use Illuminate\Auth\Access\AuthorizationException;

/**
 * Helper trait for authorization checks
 */
trait HasCompanyAuthorization {
    /**
     * Verify user belongs to company
     * @throws AuthorizationException
     */
    protected function authorizeCompany($companyId) {
        if (auth()->user()->company_id !== (int)$companyId) {
            throw new AuthorizationException('Unauthorized access to this company.');
        }
    }

    /**
     * Verify user is company admin
     * @throws AuthorizationException
     */
    protected function authorizeCompanyAdmin($companyId = null) {
        $companyId = $companyId ?? auth()->user()->company_id;
        
        if (auth()->user()->company_id !== (int)$companyId) {
            throw new AuthorizationException('Unauthorized access.');
        }

        if (!in_array(auth()->user()->role_in_company, ['owner', 'admin'])) {
            throw new AuthorizationException('Only admins can perform this action.');
        }
    }

    /**
     * Verify user is company owner
     * @throws AuthorizationException
     */
    protected function authorizeCompanyOwner($companyId = null) {
        $companyId = $companyId ?? auth()->user()->company_id;
        
        if (auth()->user()->company_id !== (int)$companyId) {
            throw new AuthorizationException('Unauthorized access.');
        }

        if (auth()->user()->role_in_company !== 'owner') {
            throw new AuthorizationException('Only company owner can perform this action.');
        }
    }
}
```

### Step 2.6: Update Policies

```php
// app/Policies/DynamicTablePolicy.php

<?php

namespace App\Policies;

use App\Models\DynamicTable;
use App\Models\User;

class DynamicTablePolicy {
    /**
     * Determine if user can view any dynamic tables
     */
    public function viewAny(User $user) {
        return $user->company_id !== null && $user->is_active;
    }

    /**
     * Determine if user can view the table
     */
    public function view(User $user, DynamicTable $table) {
        // Ensure user's company matches table's company
        return $user->company_id === $table->company_id;
    }

    /**
     * Determine if user can create tables
     */
    public function create(User $user) {
        // Check if user's company has reached table limit
        if ($user->company->hasExceededTableLimit()) {
            return false;
        }

        // Check role
        return in_array($user->role_in_company, ['owner', 'admin']);
    }

    /**
     * Determine if user can update the table
     */
    public function update(User $user, DynamicTable $table) {
        return $user->company_id === $table->company_id 
            && in_array($user->role_in_company, ['owner', 'admin']);
    }

    /**
     * Determine if user can delete the table
     */
    public function delete(User $user, DynamicTable $table) {
        return $user->company_id === $table->company_id 
            && $user->role_in_company === 'owner';
    }
}

// Usage in controllers:
public function show(DynamicTable $table) {
    $this->authorize('view', $table);
    // ... show table
}
```

### Step 2.7: Update API Controller

```php
// app/Http/Controllers/Api/BaseDynamicController.php - CRITICAL CHANGES

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\DynamicApiTrait;
use App\Traits\ApiResponse;
use App\Models\DynamicTable;
use App\Models\Permission;
use App\Models\Action;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class BaseDynamicController extends Controller {
    use DynamicApiTrait, ApiResponse;

    /**
     * CRITICAL: Check authorization with company isolation
     */
    private function checkApiAuthorization($table, $action): bool {
        $user = Auth::user();
        
        // User must be authenticated and in a company
        if (!$user || !$user->company_id || !$user->is_active) {
            return false;
        }

        // Company must be active
        if (!$user->company->is_active) {
            return false;
        }

        $cacheKey = "api_auth_{$user->id}_{$table}_{$action}";
        
        if ($cached = Cache::get($cacheKey)) {
            return $cached;
        }

        try {
            // Get table ONLY from user's company
            $dynamicTable = DynamicTable::where('name', $table)
                ->where('company_id', $user->company_id) // CRITICAL
                ->first();
            
            if (!$dynamicTable) {
                Cache::put($cacheKey, false, 3600);
                return false;
            }

            // If no menu, DENY by default
            if (!$dynamicTable->menu_id) {
                Cache::put($cacheKey, false, 3600);
                return false;
            }

            // Check permission
            $actionModel = Action::where('slug', $action)->first();
            if (!$actionModel) {
                Cache::put($cacheKey, false, 3600);
                return false;
            }

            $hasPermission = Permission::where('role_id', $user->role_id)
                ->where('company_id', $user->company_id)
                ->where('menu_id', $dynamicTable->menu_id)
                ->where('action_id', $actionModel->id)
                ->exists();

            Cache::put($cacheKey, $hasPermission, 3600);
            return $hasPermission;
        } catch (\Exception $e) {
            \Log::error("API Auth check failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * List records for current company only
     */
    public function index(Request $request, $resourceName = null) {
        $apiModel = $request->attributes->get('api_endpoint_model');
        $table = $apiModel->table_name ?? $this->tableName ?? $resourceName;

        if ($errorResponse = $this->checkTableStatus($table)) {
            return $errorResponse;
        }

        // Check authorization
        if (!$this->checkApiAuthorization($table, 'read')) {
            return $this->error('Forbidden: No permission to read this table', 403);
        }

        // Get table from CURRENT COMPANY ONLY
        $dynamicTable = DynamicTable::where('table_name', $table)
            ->where('company_id', auth()->user()->company_id)
            ->first();

        $connection = $dynamicTable ? $dynamicTable->getConnectionName() : config('database.default');

        // Query with company isolation
        $query = DB::connection($connection)
            ->table($table)
            ->where('company_id', auth()->user()->company_id); // CRITICAL

        $this->applyDynamicParams($query, $request, $table, $connection);

        $results = $this->paginateResponse($query, $request);

        return $this->paginated($results);
    }

    /**
     * Create record in current company only
     */
    public function store(Request $request, $resourceName = null) {
        $apiModel = $request->attributes->get('api_endpoint_model');
        $table = $apiModel->table_name ?? $this->tableName ?? $resourceName;
        
        if ($errorResponse = $this->checkTableStatus($table)) {
            return $errorResponse;
        }

        // Check authorization
        if (!$this->checkApiAuthorization($table, 'create')) {
            return $this->error('Forbidden: No permission to create records', 403);
        }

        $dynamicTable = DynamicTable::where('table_name', $table)
            ->where('company_id', auth()->user()->company_id)
            ->first();

        $connection = $dynamicTable ? $dynamicTable->getConnectionName() : config('database.default');

        // Generate and apply validation rules
        $rules = $this->generateValidationRules($dynamicTable);
        
        try {
            $validated = $request->validate($rules);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->error('Validation failed', 422, $e->errors());
        }

        // Add company_id to record (CRITICAL)
        $validated['company_id'] = auth()->user()->company_id;

        try {
            $id = DB::connection($connection)->table($table)->insertGetId($validated);

            return $this->success(['id' => $id], 'Record created successfully', 201);
        } catch (\Exception $e) {
            \Log::error("Store error: " . $e->getMessage());
            return $this->error('Failed to create record', 500);
        }
    }

    // Similar changes for show(), update(), destroy()
}
```

---

## 3. MIGRATION PATH

### Pre-Migration Checklist

```bash
# 1. Backup current database
mysqldump dashboard_dinamis > backup-before-multitenancy.sql

# 2. Test migrations locally
php artisan migrate

# 3. Run tests
php artisan test

# 4. Review changes
git diff database/migrations/
```

### Migration Steps

```php
// database/seeders/MigrateToMultiTenancy.php

<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MigrateToMultiTenancy extends Seeder {
    /**
     * Run the migration seeder
     * 
     * This is a one-time migration from single-tenant to multi-tenant
     */
    public function run(): void {
        // Step 1: Create default company for existing users
        DB::transaction(function () {
            $existingUsers = User::whereNull('company_id')->get();

            if ($existingUsers->isEmpty()) {
                $this->command->info('No users to migrate');
                return;
            }

            // Get first admin user (will be owner)
            $firstAdmin = $existingUsers->where('role_id', 1)->first() 
                ?? $existingUsers->first();

            // Create company
            $company = Company::create([
                'name' => 'Default Organization',
                'slug' => 'default-org',
                'email' => $firstAdmin->email,
                'plan' => 'professional',
                'owner_id' => $firstAdmin->id,
                'user_limit' => 50,
                'table_limit' => 100,
                'api_requests_per_month' => 500000,
                'storage_limit_mb' => 10240,
                'is_active' => true,
            ]);

            // Step 2: Associate all existing users with this company
            User::whereNull('company_id')->update([
                'company_id' => $company->id,
                'role_in_company' => 'admin',
                'is_active' => true,
                'activated_at' => now(),
            ]);

            // Step 3: Update all models to have company_id
            $tenantTables = [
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

            foreach ($tenantTables as $table) {
                DB::table($table)->whereNull('company_id')->update([
                    'company_id' => $company->id
                ]);
            }

            $this->command->info("✅ Migrated " . $existingUsers->count() . " users to company: {$company->name}");
        });
    }
}

// Run migration seeder
// php artisan db:seed --class=MigrateToMultiTenancy
```

---

## 4. TESTING STRATEGY

### Unit Tests

```php
// tests/Unit/Models/CompanyTest.php

<?php

namespace Tests\Unit\Models;

use App\Models\Company;
use App\Models\User;
use Tests\TestCase;

class CompanyTest extends TestCase {
    public function test_company_can_have_users() {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->assertTrue($company->users->contains($user));
    }

    public function test_company_cannot_exceed_user_limit() {
        $company = Company::factory()->create(['user_limit' => 2]);
        User::factory(2)->create(['company_id' => $company->id]);

        $this->assertTrue($company->hasExceededUserLimit());
    }

    public function test_plan_expiration() {
        $company = Company::factory()->create([
            'plan_expires_at' => now()->subDay()
        ]);

        $this->assertFalse($company->isPlanActive());
    }
}
```

### Feature Tests

```php
// tests/Feature/MultiTenancyTest.php

<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\DynamicTable;
use App\Models\User;
use Tests\TestCase;

class MultiTenancyTest extends TestCase {
    public function test_user_can_only_see_own_company_tables() {
        $company1 = Company::factory()->create();
        $company2 = Company::factory()->create();

        $user1 = User::factory()->create(['company_id' => $company1->id]);
        $user2 = User::factory()->create(['company_id' => $company2->id]);

        $table1 = DynamicTable::factory()->create(['company_id' => $company1->id]);
        $table2 = DynamicTable::factory()->create(['company_id' => $company2->id]);

        $this->actingAs($user1);
        $this->assertTrue($user1->company->dynamicTables->contains($table1));
        $this->assertFalse($user1->company->dynamicTables->contains($table2));
    }

    public function test_api_rejects_cross_company_access() {
        $company1 = Company::factory()->create();
        $company2 = Company::factory()->create();

        $user1 = User::factory()->create(['company_id' => $company1->id]);
        $table2 = DynamicTable::factory()->create([
            'company_id' => $company2->id,
            'name' => 'secret_table'
        ]);

        $this->actingAs($user1);
        $response = $this->getJson('/api/v1/secret_table');

        $response->assertStatus(403);
    }

    public function test_suspended_company_cannot_access_api() {
        $company = Company::factory()->create(['is_active' => false]);
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user);
        $response = $this->getJson('/api/v1/any-table');

        $response->assertStatus(403);
        // or redirects to suspended page
    }
}
```

---

## 5. DEPLOYMENT STRATEGY

### Step 1: Backup Everything

```bash
# Database backup
mysqldump -u root -p dashboard_dinamis > backup-$(date +%Y%m%d-%H%M%S).sql

# Files backup
tar -czf files-backup-$(date +%Y%m%d-%H%M%S).tar.gz storage/ public/uploads/
```

### Step 2: Create Feature Flag

```php
// Disable multi-tenancy temporarily
config('features.multi_tenancy_enabled', false);

// Gradually enable by company percentage
if (featureEnabled('multi_tenancy', auth()->user()->company_id)) {
    // Use new code
} else {
    // Use old code
}
```

### Step 3: Staged Rollout

```
Week 1: Internal testing only
├─ Run migrations on staging
├─ Run tests
└─ Internal team testing

Week 2: Beta users (5% of customers)
├─ Enable for 5 companies
├─ Monitor logs
└─ Collect feedback

Week 3: Early adopters (20% of customers)
├─ Enable for 20 companies
├─ Monitor performance
└─ Optimize if needed

Week 4: Full rollout (100% of customers)
├─ Enable for all
└─ Monitor for issues
```

### Step 4: Monitoring & Rollback

```php
// Monitoring checklist:
- ✅ API response times
- ✅ Database query times
- ✅ Error rates
- ✅ Login failures
- ✅ Authorization denials
- ✅ Storage usage per company

// Rollback procedure:
if (error_rate > 5%) {
    // Disable multi_tenancy feature flag
    // Restore from backup
    // Notify users
}
```

---

## ✅ CHECKLIST: MULTI-TENANCY IMPLEMENTATION

### Database
- [ ] Create `companies` table
- [ ] Modify `users` table
- [ ] Add `company_id` to all tenant tables
- [ ] Create migration seeder
- [ ] Test migrations locally
- [ ] Backup production database

### Application
- [ ] Create `Company` model
- [ ] Create `HasCompany` trait
- [ ] Update all tenant models
- [ ] Create `SetCompanyContext` middleware
- [ ] Create authorization traits
- [ ] Update policies
- [ ] Update API controller
- [ ] Test thoroughly

### Testing
- [ ] Unit tests pass
- [ ] Feature tests pass
- [ ] API tests pass
- [ ] Cross-company access blocked
- [ ] Suspended companies blocked
- [ ] Load testing done

### Deployment
- [ ] Backups created
- [ ] Feature flag created
- [ ] Staged rollout plan
- [ ] Monitoring configured
- [ ] Rollback procedure documented
- [ ] Team trained
- [ ] Deployed to staging
- [ ] Final testing
- [ ] Deployed to production

---

**This is the foundation of a true multi-tenant SaaS platform. Complete this before scaling!**

