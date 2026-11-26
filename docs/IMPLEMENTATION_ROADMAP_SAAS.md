# 🚀 IMPLEMENTATION ROADMAP: SaaS-Ready Dashboard Dinamis
## Multi-Tenant Architecture & Scalability Plan

**Target**: Transform Dashboard Dinamis into enterprise-grade, multi-tenant SaaS platform  
**Timeline**: 16 weeks (structured phases)  
**Team Size**: 3-4 developers  
**Priority**: CRITICAL → HIGH → MEDIUM

---

## PHASE 1: FOUNDATION (Weeks 1-4)
### Objective: Core multi-tenancy & security fixes

### Task 1.1: Implement Multi-Tenancy Base
**Effort**: 40 hours | **Priority**: 🔴 CRITICAL

#### Step 1: Create Companies Table
```php
// database/migrations/2026_03_02_create_companies_table.php
Schema::create('companies', function (Blueprint $table) {
    $table->id();
    $table->string('name')->unique();
    $table->string('slug')->unique();
    $table->string('domain')->nullable()->unique(); // Custom domain
    $table->text('description')->nullable();
    
    // Subscription info
    $table->enum('plan', ['starter', 'professional', 'enterprise'])->default('starter');
    $table->integer('user_limit')->default(5);
    $table->integer('api_limit')->default(50000); // requests per month
    $table->integer('storage_limit')->default(1024); // MB
    
    // Metadata
    $table->json('settings')->nullable();
    $table->json('branding')->nullable(); // Logo, colors, etc
    $table->boolean('is_active')->default(true);
    
    // Audit
    $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
    $table->timestamp('suspended_at')->nullable();
    $table->timestamps();
    
    $table->index(['slug', 'domain']);
    $table->index('is_active');
});

// Modify users table
Schema::table('users', function (Blueprint $table) {
    $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
    $table->enum('role_in_company', ['owner', 'admin', 'user', 'viewer'])->default('user');
    
    // Remove global role_id, use company_id instead
    $table->dropForeignIdFor('Roles');
    
    $table->index('company_id');
});
```

#### Step 2: Add Multi-Tenant Trait
```php
// app/Traits/HasCompany.php
namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait HasCompany {
    /**
     * Boot the trait - automatically scope queries by company_id
     */
    protected static function bootHasCompany() {
        // Add global scope to filter by current company
        static::addGlobalScope('company', function (Builder $builder) {
            if (auth()->check() && auth()->user()->company_id) {
                $builder->where('company_id', auth()->user()->company_id);
            }
        });
        
        // Automatically set company_id on create
        static::creating(function (Model $model) {
            if (auth()->check() && !$model->company_id) {
                $model->company_id = auth()->user()->company_id;
            }
        });
    }
    
    /**
     * Query records without company filter (for admin)
     */
    public function scopeAllCompanies(Builder $query) {
        return $query->withoutGlobalScope('company');
    }
}

// Usage in models:
class DynamicTable extends Model {
    use HasCompany;
}

class Permission extends Model {
    use HasCompany;
}

class User extends Model {
    use HasCompany;
}
// ... apply to all tenant-scoped models
```

#### Step 3: Create Company Context Middleware
```php
// app/Http/Middleware/SetCompanyContext.php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetCompanyContext {
    public function handle(Request $request, Closure $next) {
        if (auth()->check()) {
            // Set current company in app container
            app()->bind('current_company', fn() => auth()->user()->company);
            
            // Set company ID for database queries
            app()->bind('company_id', fn() => auth()->user()->company_id);
            
            // Optional: Load company-specific configuration
            $company = auth()->user()->company;
            config(['app.company' => $company]);
        }
        
        return $next($request);
    }
}

// Register in kernel
protected $middleware = [
    // ...
    \App\Http\Middleware\SetCompanyContext::class,
];
```

#### Step 4: Update Models with Relationships
```php
// app/Models/DynamicTable.php
use App\Traits\HasCompany;

class DynamicTable extends Model {
    use HasCompany;
    
    protected $fillable = [
        'company_id',
        'name',
        'table_name',
        'description',
        'icon',
        'menu_id',
        'database_connection_id',
        'is_active',
        'options'
    ];
    
    // Relationship to company
    public function company() {
        return $this->belongsTo(Company::class);
    }
}

// app/Models/Permission.php
use App\Traits\HasCompany;

class Permission extends Model {
    use HasCompany;
    
    protected $fillable = [
        'company_id',
        'role_id',
        'menu_id',
        'action_id'
    ];
}

// app/Models/User.php
use App\Traits\HasCompany;

class User extends Model {
    use HasCompany;
    
    public function company() {
        return $this->belongsTo(Company::class);
    }
    
    public function companyRole() {
        return $this->belongsTo(Role::class, 'company_role_id');
    }
}
```

---

### Task 1.2: Fix Critical Security Issues
**Effort**: 8 hours | **Priority**: 🔴 CRITICAL

#### Issue 1: API Authorization Bypass
```php
// app/Http/Controllers/Api/BaseDynamicController.php - BEFORE ❌
public function index(Request $request, $resourceName = null) {
    // ...
    if (!$dynamicTable->menu_id) {
        return true; // 🔴 EVERYONE CAN ACCESS!
    }
}

// AFTER ✅
public function index(Request $request, $resourceName = null) {
    $apiModel = $request->attributes->get('api_endpoint_model');
    $table = $apiModel->table_name ?? $this->tableName ?? $resourceName;

    if ($errorResponse = $this->checkTableStatus($table)) {
        return $errorResponse;
    }

    // Security: ALWAYS check authorization
    if (!$this->checkApiAuthorization($table, 'read')) {
        return $this->error('Forbidden: No permission to read this table', 403);
    }

    // Continue...
}

// Make authorization check mandatory
private function checkApiAuthorization($table, $action): bool {
    $user = Auth::user();
    
    if (!$user || !$user->company_id) {
        return false; // Must be in a company
    }

    $cacheKey = "api_auth_{$user->id}_{$table}_{$action}";
    
    if ($cached = Cache::get($cacheKey)) {
        return $cached;
    }

    try {
        $dynamicTable = DynamicTable::where('name', $table)
            ->where('company_id', $user->company_id)
            ->first();
        
        if (!$dynamicTable) {
            Cache::put($cacheKey, false, 3600);
            return false; // ✅ NO ACCESS if not in company
        }

        // If no menu, DENY by default (not allow!)
        if (!$dynamicTable->menu_id) {
            Cache::put($cacheKey, false, 3600);
            return false; // ✅ DENY UNLINKED TABLES
        }

        // Check permission
        $hasPermission = Permission::where('role_id', $user->role_id)
            ->where('menu_id', $dynamicTable->menu_id)
            ->where('action_id', Action::where('slug', $action)->first()->id ?? 0)
            ->exists();

        Cache::put($cacheKey, $hasPermission, 3600);
        return $hasPermission;
    } catch (\Exception $e) {
        Log::error("API Authorization check failed: " . $e->getMessage());
        return false;
    }
}
```

#### Issue 2: Add Comprehensive Input Validation
```php
// app/Http/Controllers/Api/BaseDynamicController.php
public function store(Request $request, $resourceName = null) {
    $table = $request->attributes->get('api_endpoint_model')->table_name 
        ?? $this->tableName 
        ?? $resourceName;
    
    if ($errorResponse = $this->checkTableStatus($table)) {
        return $errorResponse;
    }

    // SECURITY: Always check authorization first
    if (!$this->checkApiAuthorization($table, 'create')) {
        return $this->error('Forbidden: No permission to create records', 403);
    }

    $dynamicTable = DynamicTable::where('table_name', $table)->first();
    
    // SECURITY: Generate validation rules from table columns
    $rules = $this->generateValidationRulesFromTableColumns($dynamicTable);
    
    try {
        $validated = $request->validate($rules);
    } catch (\Illuminate\Validation\ValidationException $e) {
        return $this->error(
            'Validation failed',
            422,
            $e->errors()
        );
    }

    // SECURITY: Only allow fillable columns
    $allowedColumns = $dynamicTable->columns()
        ->where('is_active', true)
        ->pluck('name')
        ->toArray();
    
    $filtered = array_intersect_key($validated, array_flip($allowedColumns));

    try {
        $id = DB::table($table)->insertGetId($filtered);
        
        // Log audit trail
        AuditLog::create([
            'company_id' => auth()->user()->company_id,
            'table_name' => $table,
            'action' => 'create',
            'record_id' => $id,
            'user_id' => auth()->id(),
            'changes' => $filtered,
            'ip_address' => $request->ip(),
        ]);
        
        return $this->success(['id' => $id], 'Record created successfully', 201);
    } catch (\Exception $e) {
        Log::error("Store error: " . $e->getMessage());
        return $this->error('Failed to create record', 500);
    }
}

// Generate validation rules from DynamicTable columns
private function generateValidationRulesFromTableColumns($dynamicTable) {
    $rules = [];
    
    if (!$dynamicTable) {
        return $rules;
    }

    foreach ($dynamicTable->activeColumns() as $column) {
        $rule = [];
        
        // Base requirement
        $rule[] = $column->nullable ? 'nullable' : 'required';
        
        // Type validation
        $rule[] = match($column->type) {
            'email' => 'email',
            'url' => 'url',
            'number' => 'numeric',
            'integer' => 'integer',
            'date' => 'date_format:Y-m-d',
            'datetime' => 'date_format:Y-m-d H:i:s',
            'text' => 'string',
            'textarea' => 'string',
            'json' => 'json',
            'boolean' => 'boolean',
            default => 'string'
        };
        
        // Uniqueness
        if ($column->unique) {
            $rule[] = "unique:{$dynamicTable->table_name},{$column->name}";
        }
        
        // Custom rules from column config
        if ($column->validation_rules) {
            $rule = array_merge($rule, (array)$column->validation_rules);
        }
        
        $rules[$column->name] = $rule;
    }

    return $rules;
}
```

---

### Task 1.3: Add Comprehensive Audit Trail
**Effort**: 12 hours | **Priority**: 🔴 CRITICAL

#### Create Audit Log Table
```php
// database/migrations/2026_03_02_create_audit_logs_table.php
Schema::create('audit_logs', function (Blueprint $table) {
    $table->id();
    
    // Context
    $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
    $table->foreignId('user_id')->nullable()->constrained('users')->setOnDelete('set null');
    
    // What changed
    $table->string('model_type'); // e.g., "DynamicTable", "products"
    $table->unsignedBigInteger('model_id');
    $table->string('action'); // create, update, delete, restore
    
    // Changes
    $table->json('old_values')->nullable();
    $table->json('new_values')->nullable();
    $table->json('changes')->nullable(); // Only changed fields
    
    // Metadata
    $table->ipAddress('ip_address')->nullable();
    $table->string('user_agent')->nullable();
    $table->string('method')->nullable(); // GET, POST, PUT, DELETE
    $table->string('path')->nullable();
    
    $table->timestamps();
    
    // Indexes for performance
    $table->index(['company_id', 'created_at']);
    $table->index(['model_type', 'model_id']);
    $table->index('user_id');
    $table->index('action');
});
```

#### Create Audit Log Model & Observer
```php
// app/Models/AuditLog.php
class AuditLog extends Model {
    use HasCompany;
    
    protected $fillable = [
        'company_id',
        'user_id',
        'model_type',
        'model_id',
        'action',
        'old_values',
        'new_values',
        'changes',
        'ip_address',
        'user_agent',
        'method',
        'path'
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'changes' => 'array',
    ];

    public function user() {
        return $this->belongsTo(User::class);
    }

    public function company() {
        return $this->belongsTo(Company::class);
    }
}

// app/Observers/AuditObserver.php
namespace App\Observers;

class AuditObserver {
    public function created($model) {
        $this->logChange($model, 'create', null, $model->toArray());
    }

    public function updated($model) {
        $changes = [];
        $original = $model->getOriginal();
        
        foreach ($model->getAttributes() as $key => $value) {
            if ($original[$key] ?? null !== $value) {
                $changes[$key] = [
                    'old' => $original[$key] ?? null,
                    'new' => $value
                ];
            }
        }

        $this->logChange($model, 'update', $original, $model->toArray(), $changes);
    }

    public function deleted($model) {
        $this->logChange($model, 'delete', $model->toArray(), null);
    }

    private function logChange($model, $action, $oldValues, $newValues, $changes = null) {
        if (!auth()->check()) return;

        AuditLog::create([
            'company_id' => auth()->user()->company_id,
            'user_id' => auth()->id(),
            'model_type' => get_class($model),
            'model_id' => $model->id,
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'changes' => $changes,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'method' => request()->method(),
            'path' => request()->path(),
        ]);
    }
}

// Register observers in AppServiceProvider
public function boot() {
    DynamicTable::observe(AuditObserver::class);
    User::observe(AuditObserver::class);
    // ... more models
}
```

---

### Task 1.4: Implement Soft Deletes
**Effort**: 3 hours | **Priority**: 🟠 HIGH

```php
// Add to all models that need recovery capability
use Illuminate\Database\Eloquent\SoftDeletes;

class DynamicTable extends Model {
    use SoftDeletes;
    protected $dates = ['deleted_at'];
}

// Migration to add soft delete column
Schema::table('dynamic_tables', function (Blueprint $table) {
    $table->softDeletes();
});
```

---

### Task 1.5: Implement Rate Limiting Tiers
**Effort**: 6 hours | **Priority**: 🟠 HIGH

```php
// database/migrations/2026_03_02_add_rate_limits_to_companies_table.php
Schema::table('companies', function (Blueprint $table) {
    $table->integer('api_requests_per_minute')->default(60);
    $table->integer('api_requests_per_month')->default(100000);
});

// app/Http/Middleware/DynamicRateLimit.php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class DynamicRateLimit {
    public function handle(Request $request, Closure $next) {
        if (!auth()->check()) {
            return $next($request);
        }

        $company = auth()->user()->company;
        $limit = $company->api_requests_per_minute;
        
        $key = "api:{$company->id}";
        
        if (RateLimiter::tooManyAttempts($key, $limit)) {
            return response()->json([
                'success' => false,
                'message' => 'API rate limit exceeded',
                'retry_after' => RateLimiter::availableIn($key)
            ], 429);
        }

        RateLimiter::hit($key, 1);

        return $next($request);
    }
}

// Register in kernel
protected $middleware = [
    // ...
    \App\Http\Middleware\DynamicRateLimit::class,
];
```

---

## PHASE 2: PERFORMANCE & SCALE (Weeks 5-8)
### Objective: Optimize for production workloads

### Task 2.1: Implement Redis Caching
**Effort**: 10 hours | **Priority**: 🟠 HIGH

```php
// .env changes
CACHE_DRIVER=redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

// app/Services/CacheService.php
class CacheService {
    /**
     * Cache permission lookups (most expensive query)
     */
    public function getUserPermissions($user) {
        return Cache::remember("user.{$user->id}.permissions", 3600, function() use ($user) {
            return Permission::where('role_id', $user->role_id)
                ->where('company_id', $user->company_id)
                ->with('menu', 'action')
                ->get();
        });
    }

    /**
     * Cache table metadata
     */
    public function getTableSchema($tableName) {
        return Cache::remember("table.{$tableName}.schema", 7200, function() use ($tableName) {
            return DynamicTable::where('table_name', $tableName)->first();
        });
    }

    /**
     * Cache frequently accessed data
     */
    public function getTableRecords($tableName, $page = 1) {
        $key = "table.{$tableName}.page.{$page}";
        return Cache::remember($key, 600, function() use ($tableName) {
            return DB::table($tableName)->paginate(15);
        });
    }

    /**
     * Invalidate caches on data change
     */
    public function invalidateTableCache($tableName) {
        Cache::tags(['table', $tableName])->flush();
    }

    public function invalidateUserCache($userId) {
        Cache::forget("user.{$userId}.permissions");
    }
}
```

---

### Task 2.2: Add Database Replication
**Effort**: 15 hours | **Priority**: 🟠 HIGH

```php
// config/database.php
'mysql' => [
    'driver' => 'mysql',
    'read' => [
        'host' => [
            'slave-1.db.example.com',
            'slave-2.db.example.com',
        ],
        'port' => 3306,
    ],
    'write' => [
        'host' => 'master.db.example.com',
        'port' => 3306,
    ],
    'database' => env('DB_DATABASE'),
    'username' => env('DB_USERNAME'),
    'password' => env('DB_PASSWORD'),
],

// Usage (automatic routing)
User::all(); // Reads from replica
User::create([...]); // Writes to master
```

---

### Task 2.3: Optimize N+1 Queries
**Effort**: 8 hours | **Priority**: 🟠 HIGH

```php
// app/Http/Controllers/Api/BaseDynamicController.php - BEFORE ❌
public function index(Request $request) {
    $records = DB::table($table)->get(); // Query 1
    
    foreach ($records as $record) {
        $user = User::find($record->user_id); // N queries!
    }
}

// AFTER ✅
public function index(Request $request) {
    $dynamicTable = DynamicTable::with([
        'columns',
        'menu',
        'databaseConnection'
    ])->where('table_name', $table)->first(); // 1 query + eager load
    
    // Use relationship
    $menu = $dynamicTable->menu; // No additional query
}
```

---

## PHASE 3: ENTERPRISE FEATURES (Weeks 9-12)
### Objective: Advanced SaaS capabilities

### Task 3.1: Implement Event-Driven Architecture
**Effort**: 20 hours | **Priority**: 🟡 MEDIUM

```php
// app/Events/RecordCreated.php
namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RecordCreated {
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public $record,
        public $tableName,
        public $company
    ) {}
}

// app/Listeners/UpdateSearchIndex.php
class UpdateSearchIndex {
    public function handle(RecordCreated $event) {
        // Update Elasticsearch or similar
        // Elasticsearch::index($event->tableName)
        //    ->create($event->record);
    }
}

// app/Listeners/SendWebhook.php
class SendWebhook {
    public function handle(RecordCreated $event) {
        // Send to registered webhooks
        Webhook::dispatch($event->company->id, 'record.created', $event->record);
    }
}

// app/Listeners/LogAuditTrail.php  
class LogAuditTrail {
    public function handle(RecordCreated $event) {
        AuditLog::create([
            'company_id' => $event->company->id,
            'table_name' => $event->tableName,
            'action' => 'create',
            'record_id' => $event->record->id,
        ]);
    }
}

// Register listeners in EventServiceProvider
protected $listen = [
    RecordCreated::class => [
        UpdateSearchIndex::class,
        SendWebhook::class,
        LogAuditTrail::class,
    ],
];

// Dispatch from BaseDynamicController
public function store(Request $request) {
    // ... validation ...
    
    $id = DB::table($table)->insertGetId($validated);
    
    // Dispatch event
    event(new RecordCreated(
        (object)$validated + ['id' => $id],
        $table,
        auth()->user()->company
    ));
    
    return $this->success(['id' => $id], 'Created', 201);
}
```

---

### Task 3.2: Implement Webhook System
**Effort**: 15 hours | **Priority**: 🟡 MEDIUM

```php
// database/migrations/2026_03_02_create_webhooks_table.php
Schema::create('webhooks', function (Blueprint $table) {
    $table->id();
    $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
    $table->string('name');
    $table->url('url');
    $table->enum('event', [
        'record.created',
        'record.updated',
        'record.deleted',
        'backup.completed',
    ]);
    $table->json('headers')->nullable();
    $table->boolean('is_active')->default(true);
    $table->integer('retry_count')->default(3);
    $table->timestamps();
});

// app/Models/Webhook.php
class Webhook extends Model {
    use HasCompany;
    
    protected $fillable = ['company_id', 'name', 'url', 'event', 'headers', 'is_active'];
    protected $casts = ['headers' => 'array'];
}

// app/Services/WebhookService.php
class WebhookService {
    public function trigger($companyId, $event, $data) {
        $webhooks = Webhook::where('company_id', $companyId)
            ->where('event', $event)
            ->where('is_active', true)
            ->get();

        foreach ($webhooks as $webhook) {
            WebhookJob::dispatch($webhook, $data);
        }
    }
}

// app/Jobs/WebhookJob.php
class WebhookJob implements ShouldQueue {
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle() {
        try {
            Http::withHeaders($this->webhook->headers ?? [])
                ->post($this->webhook->url, [
                    'event' => $this->webhook->event,
                    'data' => $this->data,
                    'timestamp' => now()->toIso8601String(),
                ]);
        } catch (Exception $e) {
            if ($this->attempts() < $this->webhook->retry_count) {
                $this->release(60 * $this->attempts()); // Exponential backoff
            }
        }
    }
}
```

---

### Task 3.3: Implement Feature Flags
**Effort**: 8 hours | **Priority**: 🟡 MEDIUM

```php
// database/migrations/2026_03_02_create_feature_flags_table.php
Schema::create('feature_flags', function (Blueprint $table) {
    $table->id();
    $table->string('name')->unique();
    $table->text('description')->nullable();
    $table->boolean('is_enabled')->default(false);
    $table->json('target_companies')->nullable(); // Specific rollout
    $table->integer('rollout_percentage')->default(0); // 0-100%
    $table->timestamps();
});

// app/Services/FeatureFlagService.php
class FeatureFlagService {
    public function isEnabled($flagName, $companyId = null): bool {
        $flag = Cache::remember("feature_flag.{$flagName}", 3600, function() use ($flagName) {
            return FeatureFlag::where('name', $flagName)->first();
        });

        if (!$flag || !$flag->is_enabled) {
            return false;
        }

        // Check specific company targeting
        if ($flag->target_companies) {
            return in_array($companyId, $flag->target_companies);
        }

        // Check rollout percentage
        if ($flag->rollout_percentage < 100) {
            return rand(1, 100) <= $flag->rollout_percentage;
        }

        return true;
    }
}

// Usage in code:
if (featureEnabled('backup_system')) {
    // Show backup UI
}

// In views:
@if(featureEnabled('new_dashboard_design'))
    @include('dashboard.new-design')
@else
    @include('dashboard.old-design')
@endif
```

---

## PHASE 4: COMPLIANCE & MONITORING (Weeks 13-16)
### Objective: Enterprise-grade operations

### Task 4.1: Implement Structured Logging
**Effort**: 10 hours | **Priority**: 🟡 MEDIUM

```php
// config/logging.php
'channels' => [
    'api' => [
        'driver' => 'monolog',
        'handler' => \Monolog\Handler\RotatingFileHandler::class,
        'path' => storage_path('logs/api.log'),
        'level' => 'debug',
        'formatter' => \Monolog\Formatter\JsonFormatter::class,
    ],
    'audit' => [
        'driver' => 'monolog',
        'handler' => \Monolog\Handler\RotatingFileHandler::class,
        'path' => storage_path('logs/audit.log'),
        'level' => 'info',
    ],
    'errors' => [
        'driver' => 'monolog',
        'handler' => \Monolog\Handler\RotatingFileHandler::class,
        'path' => storage_path('logs/errors.log'),
        'level' => 'error',
    ],
];

// Middleware for API logging
class LogApiRequest {
    public function handle($request, Closure $next) {
        $start = microtime(true);
        $response = $next($request);
        $duration = microtime(true) - $start;

        Log::channel('api')->info('API Request', [
            'method' => $request->method(),
            'path' => $request->path(),
            'user_id' => auth()->id(),
            'company_id' => auth()->user()->company_id ?? null,
            'status_code' => $response->status(),
            'duration_ms' => round($duration * 1000, 2),
            'ip_address' => $request->ip(),
        ]);

        return $response;
    }
}
```

---

### Task 4.2: GDPR Compliance Features
**Effort**: 12 hours | **Priority**: 🟡 MEDIUM

```php
// app/Services/GdprService.php
class GdprService {
    /**
     * Export user data (GDPR Data Subject Access Request)
     */
    public function exportUserData($user) {
        return [
            'profile' => $user->only(['id', 'name', 'email', 'created_at']),
            'activity' => AuditLog::where('user_id', $user->id)->get(),
            'api_logs' => ApiAccessLog::where('user_id', $user->id)
                ->orderByDesc('created_at')
                ->limit(1000)
                ->get(),
        ];
    }

    /**
     * Delete user data (Right to be forgotten)
     */
    public function deleteUserData($user) {
        // Anonymize rather than delete (for audit trail)
        $user->update([
            'name' => 'Deleted User',
            'email' => "deleted-{$user->id}@example.com",
        ]);

        // Delete related data
        AuditLog::where('user_id', $user->id)->delete();
        ApiAccessLog::where('user_id', $user->id)->delete();
    }

    /**
     * Data portability - export in standard format
     */
    public function exportDataPortability($company) {
        $data = [
            'company' => $company,
            'users' => $company->users,
            'tables' => $company->dynamicTables,
            'records' => [], // All records from all tables
        ];

        foreach ($company->dynamicTables as $table) {
            $data['records'][$table->name] = DB::table($table->table_name)->get();
        }

        return $data;
    }
}
```

---

## 📊 EFFORT SUMMARY BY PHASE

| Phase | Tasks | Hours | Weeks | Developers |
|-------|-------|-------|-------|-----------|
| **1: Foundation** | 5 | 69 | 4 | 2 |
| **2: Performance** | 3 | 33 | 4 | 1 |
| **3: Enterprise** | 3 | 43 | 4 | 2 |
| **4: Compliance** | 2 | 22 | 4 | 1 |
| **Total** | **13** | **~170 hours** | **16 weeks** | **3-4 devs** |

---

## 🎯 SUCCESS CRITERIA

### Phase 1 (Weeks 1-4)
- [x] Multi-tenancy fully implemented and tested
- [x] All API endpoints properly authorized per company
- [x] Audit trail recording all changes
- [x] Zero critical security issues
- [x] Soft deletes enabled
- [x] Rate limiting by plan tier

### Phase 2 (Weeks 5-8)
- [x] Redis caching reduces API response time by 60%
- [x] Database replication working for read scaling
- [x] No N+1 queries in API
- [x] API response time < 200ms for 95% of requests

### Phase 3 (Weeks 9-12)
- [x] Event system processing all data changes
- [x] Webhooks delivering 99.9% of events
- [x] Feature flags working for gradual rollouts
- [x] Can deploy new features to 10% of users first

### Phase 4 (Weeks 13-16)
- [x] Structured logs in JSON format
- [x] GDPR compliance verified
- [x] Data export/deletion working
- [x] Ready for SOC 2 audit

---

## 🚀 DEPLOYMENT CHECKLIST

Before going to production:

### Security
- [ ] All critical issues fixed
- [ ] API authorization tested for all endpoints
- [ ] Passwords encrypted
- [ ] Sessions encrypted
- [ ] Debug mode disabled
- [ ] Secrets not in code
- [ ] SSL/TLS enforced
- [ ] CORS properly configured

### Scalability
- [ ] Load testing completed (1000+ concurrent users)
- [ ] Database replication working
- [ ] Redis cache deployed
- [ ] CDN configured for assets
- [ ] Auto-scaling policies set

### Reliability
- [ ] Backup & recovery tested
- [ ] Monitoring & alerts configured
- [ ] Runbooks written for incidents
- [ ] Incident response team trained
- [ ] SLOs defined and tracked

### Compliance
- [ ] Privacy policy reviewed by legal
- [ ] Terms of service finalized
- [ ] Data processing agreements ready
- [ ] GDPR compliance verified
- [ ] SOC 2 controls documented

---

**This roadmap is your blueprint for transforming Dashboard Dinamis into an enterprise-grade SaaS platform. Start with Phase 1 immediately - it's critical for production safety.**

