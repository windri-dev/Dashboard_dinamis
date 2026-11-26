# 🚀 Dashboard Dinamis - Quick Start Development Guide

Panduan cepat untuk developer yang ingin mulai develop project Dashboard Dinamis.

## ⚡ 5 Menit Setup

```bash
# 1. Clone & setup
git clone <repository-url>
cd dashboard_dinamis

# 2. Install & configure
cp .env.example .env
php artisan key:generate
composer install
npm install

# 3. Database setup
php artisan migrate
php artisan db:seed

# 4. Start development (runs everything)
composer run dev
```

**Access**: http://localhost:8000  
**Admin**: `admin` / `admin123`

---

## 📚 Essential Documentation

| Dokumen | Untuk |
|---------|-------|
| `docs/COMPLETE_PROJECT_DOCUMENTATION.md` | 📖 Referensi lengkap semua fitur & arsitektur |
| `docs/BEST_PRACTICES_DYNAMIC_API.md` | 🔌 Cara menggunakan API endpoint |
| `docs/DATA_TYPES_GUIDE.md` | 📝 Tipe data yang didukung |
| `docs/BACKUP_IMPORT_GUIDE.md` | 💾 Backup & restore procedures |
| **Skills di `.cursor/skills/`** | ⚡ Shortcut untuk AI assistant (Anda!)**

---

## 🎯 Project Architecture (30 detik version)

```
User Request
    ↓
Routes (web.php / api.php)
    ↓
Controller (handles request, validates input)
    ↓
Service (business logic)
    ↓
Model (Eloquent ORM)
    ↓
Database (MySQL)
```

**Folder Structure**:
- `app/Http/Controllers/` - Penanganan request
- `app/Services/` - Business logic
- `app/Models/` - Database models
- `routes/` - Route definitions
- `resources/views/` - Blade templates
- `database/migrations/` - Schema definitions

---

## 🔧 Common Development Tasks

### 1️⃣ Create New Feature

```bash
# 1. Create model, migration, controller
php artisan make:model Product -m -c -r

# 2. Define migration (database/migrations/xxxx_create_products_table.php)
# 3. Create service (app/Services/ProductService.php)
# 4. Use service in controller
# 5. Create routes in routes/web.php
# 6. Create views in resources/views/products/
```

### 2️⃣ Create Dynamic Table (UI)

```
Settings → Dynamic Tables → Create New Table
  ↓
Enter name (e.g., "products")
  ↓
Manage Columns (add fields, set types)
  ↓
API auto-created at /api/v1/products
```

### 3️⃣ Set User Permissions (RBAC)

```php
// In seeder or controller:
Permission::create([
    'menu_id' => $menu->id,          // Which menu?
    'action_id' => $action->id,      // What action? (create/read/update/delete)
    'role_id' => $role->id           // Which role?
]);

// In blade template, check:
@if(auth()->user()->hasPermission($menuId, $actionId))
    <!-- Show button/feature -->
@endif
```

### 4️⃣ Query Dynamic Table

```php
// Get records from dynamic table
$table = DynamicTable::find($tableId);
$records = DB::table($table->name)
    ->where('name', 'like', "%search%")
    ->orderBy('created_at', 'desc')
    ->paginate(15);

// With validation
$columns = $table->columns()->get();
```

### 5️⃣ Create API Endpoint

**Auto-generated for each dynamic table**:
```
GET    /api/v1/{table}              - List records
GET    /api/v1/{table}/{id}         - Get record
POST   /api/v1/{table}              - Create record
PUT    /api/v1/{table}/{id}         - Update record
DELETE /api/v1/{table}/{id}         - Delete record
```

**Example queries**:
```bash
# List with search & filter
curl "http://localhost:8000/api/v1/products?search=laptop&filter_category=electronics&sort_by=price&sort_order=asc"

# Create
curl -X POST http://localhost:8000/api/v1/products \
  -H "Authorization: Bearer TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"name":"Product","price":100000}'

# Update
curl -X PUT http://localhost:8000/api/v1/products/1 \
  -H "Authorization: Bearer TOKEN" \
  -d '{"name":"Updated Product"}'

# Delete
curl -X DELETE http://localhost:8000/api/v1/products/1 \
  -H "Authorization: Bearer TOKEN"
```

### 6️⃣ Add Column to Existing Table

**Option A: Programmatic**
```php
// Create migration
php artisan make:migration add_description_to_products

// In migration file:
Schema::table('products', function (Blueprint $table) {
    $table->text('description')->nullable();
});

// Run
php artisan migrate
```

**Option B: UI**
```
Settings → Dynamic Tables → [table] → Manage Columns → Add Column
```

### 7️⃣ Implement Data Validation

```php
// In form request (app/Http/Requests/StoreProductRequest.php)
public function rules(): array {
    return [
        'name' => 'required|string|max:255|unique:products',
        'price' => 'required|numeric|min:0',
        'category' => 'required|in:electronics,accessories',
        'image' => 'nullable|image|mimes:jpeg,png|max:2048'
    ];
}

// In controller
public function store(StoreProductRequest $request, ProductService $service) {
    $product = $service->create($request->validated());
    return redirect()->route('products.show', $product);
}
```

### 8️⃣ Use Services for Complex Logic

```php
// app/Services/ProductService.php
class ProductService {
    public function create(array $data): Product {
        // Validate data
        // Process files
        // Generate slugs
        // Log action
        return Product::create($data);
    }

    public function generateData(int $count): void {
        // Complex data generation
        Product::factory($count)->create();
    }
}

// In controller: Inject & use
class ProductController {
    public function __construct(private ProductService $service) {}

    public function store(StoreProductRequest $request) {
        return $this->service->create($request->validated());
    }
}
```

### 9️⃣ Export Data to CSV

```bash
# Via UI
Table view → Select records → Export to CSV

# Via API
POST /api/v1/csv/export
{
  "table": "products",
  "columns": ["id", "name", "price"],
  "filters": {"category": "electronics"}
}
```

### 🔟 Backup & Restore

```bash
# Via UI
Settings → Backup & Restore → Create Backup

# CLI
php artisan backup:database
```

---

## 🔐 Security Best Practices

```php
// ✅ DO: Use ORM (Eloquent) - prevents SQL injection
User::where('email', $email)->first();

// ❌ DON'T: String concatenation
DB::raw("SELECT * FROM users WHERE email = '$email'");

// ✅ DO: Validate file uploads
$validated = $request->validate([
    'file' => 'required|file|mimes:pdf,docx|max:5120'
]);

// ✅ DO: Check permissions before operations
$this->authorize('update', $product);

// ✅ DO: Use CSRF protection (automatic in Laravel)
<!-- In forms: -->
@csrf

// ✅ DO: Escape output in templates
{{ $user->name }}  <!-- Escaped -->
{!! $html !!}      <!-- Unescaped (only when necessary) -->
```

---

## 🐛 Debugging Tips

```bash
# 1. Check logs
tail -f storage/logs/laravel.log

# 2. Enable debug mode
APP_DEBUG=true (in .env)

# 3. Interactive shell
php artisan tinker
  >> User::first()
  >> DynamicTable::all()

# 4. Query debugging
DB::listen(function($query) {
    dump($query->sql, $query->bindings);
});

# 5. Check routes
php artisan route:list
php artisan route:list --name=product

# 6. Clear cache
php artisan cache:clear
php artisan config:clear
php artisan view:clear

# 7. Database shell
mysql -u root dashboard_dinamis
  > SHOW TABLES;
  > SELECT * FROM products;
```

---

## 📁 Where to Put Things

| What | Where |
|------|-------|
| New feature logic | `app/Services/FeatureService.php` |
| Database model | `app/Models/Feature.php` |
| Route handler | `app/Http/Controllers/FeatureController.php` |
| Input validation | `app/Http/Requests/StoreFeatureRequest.php` |
| List/create/edit view | `resources/views/features/` |
| API endpoint | Auto via `BaseDynamicController` |
| Middleware logic | `app/Http/Middleware/` |
| Database change | `database/migrations/` |
| Test data | `database/seeders/` |
| Reusable code | `app/Traits/` |

---

## 🔌 Using Skills (AI Assistant Help)

Created 3 skills in `.cursor/skills/`:

1. **`dashboard-dinamis-development`** - Architecture, patterns, workflows
2. **`dashboard-dinamis-quick-reference`** - Commands, snippets, files
3. **`dashboard-dinamis-api-database`** - DB schema, API reference

**How to use**: Just ask questions or mention these topics:
- "How do I create a new dynamic table?"
- "Show me the permission checking pattern"
- "What's the API response format?"
- "Where should I put this service?"

---

## 📊 Database Quick Reference

**Core Tables**:
- `users` - User accounts
- `roles` - User roles (admin, user, manager)
- `permissions` - RBAC matrix (role × menu × action)
- `dynamic_tables` - Metadata for user-created tables
- `table_columns` - Column definitions
- `dynamic_menus` - Navigation menu structure
- `api_endpoints` - API endpoint configs
- And 15+ more...

**Key Relationships**:
```
User → Role (many-to-one)
Role → Permissions (one-to-many)
DynamicTable → TableColumns (one-to-many)
```

---

## 🎓 Learning Path

### Day 1: Understand the System
1. Read: `docs/COMPLETE_PROJECT_DOCUMENTATION.md` (overview)
2. Explore: `routes/web.php` and `routes/api.php`
3. Check: Database schema via `database/migrations/`

### Day 2: Make a Small Change
1. Create new dynamic table via UI
2. Query it programmatically
3. Add a column

### Day 3: Build a New Feature
1. Create migration & model
2. Create service with business logic
3. Create controller using service
4. Add routes
5. Create views

### Day 4: Work with APIs
1. Test existing API endpoints with curl/Postman
2. Create custom API endpoint
3. Test filtering, searching, pagination

### Day 5: Advanced Topics
1. RBAC system & permissions
2. File uploads
3. Data generation & backup
4. API rate limiting

---

## 🆘 Common Issues

| Issue | Solution |
|-------|----------|
| `composer install` fails | Run `composer update --no-scripts` |
| Database connection error | Check `.env` credentials, create database |
| File upload fails | Run `chmod -R 775 storage bootstrap/cache` |
| API returns 401 | Login & use token in Authorization header |
| Assets not loading | Run `npm run build` |
| 2FA not working | Clear token: `tinker` → `User::first()->two_factor_secret = null; $user->save()` |
| Vite errors | Delete `node_modules`, run `npm install` again |

---

## 📞 Getting Help

1. **Check logs**: `storage/logs/laravel.log`
2. **Read docs**: Browse `docs/` folder
3. **Use skills**: Ask AI assistant (uses `.cursor/skills/`)
4. **Database inspect**: `php artisan tinker`
5. **API test**: Use Postman or curl
6. **Git history**: `git log` to see changes

---

## ⚡ Pro Tips

- Use `composer run dev` in development (runs server + queue + logs + vite)
- Always run `php artisan migrate` after git pull
- Create feature branches: `git checkout -b feature/my-feature`
- Use `.env.example` as reference, never commit `.env`
- Test APIs with Postman before integrating
- Check permissions before deploying features
- Use migrations for all schema changes
- Keep services focused on one domain

---

## 📚 Project URLs

- **App**: http://localhost:8000
- **API**: http://localhost:8000/api/v1
- **Docs**: `docs/` folder in project root
- **Admin Panel**: http://localhost:8000/dashboard
- **Settings**: http://localhost:8000/settings

---

## 🎉 You're Ready!

Start with understanding the architecture, then build something small, then tackle bigger features. All the documentation and skills are here to help!

**Questions?** Use the AI assistant - it has access to all project documentation and skills!

---

*Last Updated: March 2, 2026*
