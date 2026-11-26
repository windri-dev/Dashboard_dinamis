# 🔧 MIDDLEWARE REGISTRATION GUIDE
## SetCompanyContext Middleware - Installation

**Important**: Middleware HARUS diregister di `bootstrap/app.php`, bukan di AppServiceProvider.

---

## ⚠️ WHAT'S IN AppServiceProvider.php?

File `app/Providers/AppServiceProvider.php` yang sudah saya update:

```php
private function registerMiddleware(): void
{
    // Middleware registration moved to bootstrap/app.php
    // See: withMiddleware() section in bootstrap/app.php
}

private function registerObservers(): void
{
    \App\Models\DynamicTable::observe(\App\Observers\AuditObserver::class);
    // ... observers still registered here (CORRECT ✓)
}
```

**Penjelasan**:
- ✅ Observers registration di AppServiceProvider = CORRECT (auto-logging works)
- ❌ Middleware registration di AppServiceProvider = WRONG (doesn't work in Laravel 11)
- ✅ Middleware registration di bootstrap/app.php = CORRECT (what we need to do)

---

## ✅ CORRECT: Register in bootstrap/app.php

### Step 1: Buka File `bootstrap/app.php`

Lokasi: `bootstrap/app.php` (pada root directory project)

### Step 2: Cari Section `withMiddleware`

```php
->withMiddleware(function (Middleware $middleware) {
    // Add here!
})
```

### Step 3: Add Middleware Registration

Dalam function tersebut, tambahkan:

```php
$middleware->appendToGroup('web', \App\Http\Middleware\SetCompanyContext::class);
$middleware->appendToGroup('api', \App\Http\Middleware\SetCompanyContext::class);
```

### Step 4: Complete Example

Berikut adalah bagaimana file seharusnya terlihat:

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
        // ✅ ADD THESE TWO LINES:
        $middleware->appendToGroup('web', \App\Http\Middleware\SetCompanyContext::class);
        $middleware->appendToGroup('api', \App\Http\Middleware\SetCompanyContext::class);
        
        // Keep any existing middleware here...
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })
    ->create();
```

---

## 🔍 VERIFICATION

Setelah add middleware, verify dengan:

```bash
# 1. Check syntax
php artisan tinker
>>> exit

# 2. Test app loads
php artisan serve

# 3. In browser, visit http://localhost:8000
# Should load without errors

# 4. Check middleware is applied
php artisan tinker
>>> auth()->loginUsingId(1);
>>> auth()->user()->company_id; // Should not be null if seeded
>>> auth()->user()->company->name; // Should show company
>>> exit
```

---

## 🎯 WHAT EACH MIDDLEWARE GROUP DOES

### `web` Middleware Group
- Applied to: Web routes (HTML form submissions)
- Example: Dashboard UI, table CRUD operations
- SetCompanyContext: Sets company context from authenticated user

### `api` Middleware Group
- Applied to: API routes (/api/v1/*)
- Example: API calls, JSON responses
- SetCompanyContext: Sets company context for API requests

---

## 📊 MIDDLEWARE EXECUTION FLOW

```
Request
  ↓
Route Matching
  ↓
Middleware Chain:
  ├─ web/api group middlewares (auth, SetCompanyContext, etc)
  ├─ SetCompanyContext runs:
  │  ├─ Check if user authenticated
  │  ├─ Check company is active
  │  ├─ Check plan not expired
  │  ├─ Set company in app container
  │  └─ Share to views
  │
Controller
  ↓
Response
```

---

## ❌ COMMON MISTAKES TO AVOID

### Mistake 1: Middleware di AppServiceProvider
```php
// ❌ WRONG
class AppServiceProvider extends ServiceProvider {
    public function boot() {
        Route::middleware(SetCompanyContext::class)->group(function () {
            // This doesn't work!
        });
    }
}
```

**Fix**: Move to `bootstrap/app.php` withMiddleware section

### Mistake 2: Wrong Import
```php
// ❌ WRONG
use SetCompanyContext;  // Wrong namespace!

// ✅ CORRECT
use \App\Http\Middleware\SetCompanyContext;
```

### Mistake 3: Typo dalam Nama File
```php
// ❌ WRONG
SetCompanyContextMiddleware::class  // Wrong name!

// ✅ CORRECT
SetCompanyContext::class  // File adalah SetCompanyContext.php
```

### Mistake 4: Forgot to Create Seeder
```php
// If company_id is null, middleware can't set company
// MUST run:
php artisan db:seed --class=MigrateToMultiTenancy
```

---

## 🔐 SECURITY CHECK

Setelah middleware registered:

```bash
# 1. Verify middleware applies
php artisan route:list | grep middleware

# 2. Check user company
php artisan tinker
>>> User::first()->company_id; // Must not be null
>>> User::first()->company->is_active; // Must be true

# 3. Check suspended company blocks user
>>> $company = Company::first();
>>> $company->suspend('Testing');
>>> # Now try to login - should be blocked

# 4. Unsuspend
>>> $company->unsuspend();
>>> # Now can login again
```

---

## 🚀 NEXT STEPS

After registering middleware:

1. **Test login**: `php artisan serve` → visit http://localhost:8000
2. **Check company context**: Via tinker commands above
3. **Integrate API auth**: Update BaseDynamicController
4. **Run full test suite**: `php artisan test`

---

## 📞 TROUBLESHOOTING

### Middleware not applying?

1. **Check file location**: Must be `bootstrap/app.php` (not `app/bootstrap.php`)
2. **Check syntax**: No typos in middleware registration
3. **Clear cache**: `php artisan cache:clear`
4. **Restart server**: Stop and start `php artisan serve`

### Company not set on requests?

1. **Check seeder ran**: `php artisan db:seed --class=MigrateToMultiTenancy`
2. **Check user company_id**: `php artisan tinker` → `User::first()->company_id`
3. **Check middleware registered**: Verify it's in bootstrap/app.php
4. **Check logs**: `tail -f storage/logs/laravel.log`

### Users getting blocked?

1. **Check company is_active**: `Company::first()->is_active` should be true
2. **Check plan not expired**: `Company::first()->plan_expires_at` should be null or future date
3. **Suspend/unsuspend**: Use `$company->suspend()` / `$company->unsuspend()`

---

## ✅ COMPLETE CHECKLIST

Before considering middleware setup complete:

- [ ] SetCompanyContext middleware file exists: `app/Http/Middleware/SetCompanyContext.php`
- [ ] Middleware registered in `bootstrap/app.php`
- [ ] Both 'web' and 'api' groups include the middleware
- [ ] Syntax is correct (no typos)
- [ ] Seeder ran: `MigrateToMultiTenancy`
- [ ] Default company created
- [ ] All users have company_id assigned
- [ ] App loads without errors
- [ ] Can log in
- [ ] Middleware is applied (tested in tinker)
- [ ] Company context available in requests

---

**Once all checked: Middleware setup complete! ✓**

