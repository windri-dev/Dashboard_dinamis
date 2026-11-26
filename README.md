# 🚀 Dashboard Dinamis - Laravel Dynamic Table Management System

![Laravel](https://img.shields.io/badge/Laravel-11-red?style=for-the-badge&logo=laravel)
![PHP](https://img.shields.io/badge/PHP-8.2+-blue?style=for-the-badge&logo=php)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5-purple?style=for-the-badge&logo=bootstrap)
![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)

## 📚 Documentation

Untuk memahami sistem ini secara mendalam, silakan baca dokumentasi berikut secara berurutan:

1.  **[Installation Guide](docs/INSTALLATION.md)** - Panduan instalasi dan setup awal.
2.  **[System Documentation](docs/PROJECT_SYSTEM_DOCUMENTATION.md)** - Penjelasan arsitektur, engine dinamis, dan logika inti.
3.  **[User Manual](docs/USER_MANUAL.md)** - Panduan cara menggunakan dashboard dan fitur-fiturnya.
4.  **[Data Types Guide](docs/DATA_TYPES_GUIDE.md)** - Referensi tipe data kolom yang didukung oleh sistem.
5.  **[Dynamic API Best Practices](docs/BEST_PRACTICES_DYNAMIC_API.md)** - Panduan lengkap penggunaan API, filter, dan integrasi.
6.  **[Semi-Manual Seeding Guide](docs/PANDUAN_SEMI_MANUAL.md)** - Teknik khusus untuk generasi data dummy yang spesifik.
7.  **[Backup & Import Guide](docs/BACKUP_IMPORT_GUIDE.md)** - ⭐ **NEW** Panduan lengkap backup database, restore, dan import data (SQL, CSV, JSON, Excel).

---

## 🎨 **UI/UX FEATURES - Updated October 15, 2025**

### ⭐ **NEW FEATURES (Latest Update)**
- ✅ **Bulk Operations**: Select multiple records with checkboxes for bulk delete/download
- ✅ **Data Generator from Sample**: Generate dummy data based on existing sample record
- ✅ **Enhanced Security**: Progressive punishment system for excessive requests
- ✅ **Print Management**: Professional print layout for table data
- ✅ **Advanced File Handling**: Support for multiple file types with preview
- ✅ **Smart Data Patterns**: AI-like data generation based on column patterns

### 🎯 **Core Functionality**

### **Modern Action System**
- **✅ View Button**: Lihat detail data dengan modal yang responsive
- **✅ Edit Button**: Edit data dengan form validation
- **✅ Delete Button**: Hapus data dengan konfirmasi
- **✅ Card-based Actions**: Design modern dengan hover effects
- **✅ Consistent Styling**: Semua tabel menggunakan design system yang sama

### **Enhanced CSS Framework**
- **🎨 Modern Design System**: 3,890+ lines CSS dengan theme support
- **🌙 Auto Dark Mode**: Deteksi sistem preference
- **📱 Responsive Design**: 4 breakpoints (992px, 768px, 576px, 480px)
- **⚡ Performance Optimized**: CSS containment & will-change properties
- **♿ Accessibility**: Screen reader support, reduced motion, focus indicators

### **Action Buttons Consistency**
```html
<!-- Consistent Action Pattern -->
<div class="action-buttons">
    <div class="action-card-mini view-card">
        <button class="btn-action-card" title="Lihat Detail">
            <i class="fas fa-eye"></i>
        </button>
    </div>
    <div class="action-card-mini edit-card">
        <button class="btn-action-card" title="Edit Data">
            <i class="fas fa-edit"></i>
        </button>
    </div>
    <div class="action-card-mini delete-card">
        <button class="btn-action-card" title="Hapus Data">
            <i class="fas fa-trash"></i>
        </button>
    </div>
</div>
```

## 🛠️ **TECHNICAL FEATURES**

### **Permission System**
- **Role-Based Access Control (RBAC)**
- **Menu-level permissions**
- **Action-level permissions** (Create, Read, Update, Delete)
- **Dynamic permission assignment**

### **Table Management**
- **Dynamic column creation**
- **Multiple data types** (text, number, date, boolean, file, image)
- **Search & filtering**
- **Pagination with customizable per-page options**
- **Sortable columns**

### **File Management**
- **Image upload with thumbnail preview**
- **File upload with download links**
- **Storage path management**
- **File type validation**

## 📊 **DATABASE ARCHITECTURE**

### **Core Tables**
```
├── users (User management)
├── roles (Role definitions)  
├── permissions (Permission matrix)
├── actions (CRUD operations)
├── dynamic_menus (Menu structure)
├── dynamic_menu_items (Menu items)
├── dynamic_tables (Table definitions)
└── table_columns (Column specifications)
```

### **Permission Matrix**
```
Menu → Action → Permission
├── Tables
│   ├── Create → permission_id: 1
│   ├── Read   → permission_id: 2
│   ├── Update → permission_id: 3
│   └── Delete → permission_id: 4
├── Users
│   ├── Create → permission_id: 5
│   └── ...
```

## 🔥 **ADVANCED FEATURES**

### **1. Bulk Operations System**
```html
<!-- Select All Checkbox -->
<th class="checkbox-cell">
    <input type="checkbox" id="selectAll" class="form-check-input">
</th>

<!-- Row Checkboxes -->
<td class="checkbox-cell">
    <input type="checkbox" class="form-check-input row-checkbox" value="{{ $row->id }}">
</td>
```

**Bulk Actions Available:**
- ✅ **Bulk Delete**: Delete multiple records with permission check
- ✅ **Bulk Download**: Export selected records to CSV
- ✅ **Bulk Clear**: Clear all selections
- ✅ **Smart Selection**: Select all with automatic state management

**JavaScript Implementation:**
```javascript
// Auto show/hide bulk actions panel
function toggleBulkActions() {
    const checkedBoxes = document.querySelectorAll('.row-checkbox:checked');
    const bulkActions = document.getElementById('bulkActions');
    
    if (checkedBoxes.length > 0) {
        bulkActions.style.display = 'block';
    } else {
        bulkActions.style.display = 'none';
    }
}
```

### **2. Smart Data Generator**
Generate dummy data based on existing sample record with intelligent pattern recognition:

**Supported Patterns:**
- 📧 **Email Detection**: `user@email.com` → generates realistic emails
- 📱 **Phone Numbers**: `081234567890` → generates valid phone patterns  
- 👤 **Names**: `John Doe` → generates realistic names using Faker
- 🏢 **Companies**: `PT. ABC` → generates company names
- 🏠 **Addresses**: Auto-detects and generates addresses
- 🔢 **Sequential IDs**: `PRD001` → `PRD002`, `PRD003`, etc.
- 📅 **Date Patterns**: Generates dates within realistic ranges
- 💰 **Price Patterns**: Generates prices within reasonable ranges

**Usage Example:**
```php
// Generate 100 records based on first record
POST /table/{id}/generate-sample
{
    "record_count": 100
}
```

**Sample Generation Logic:**
```php
// String pattern detection
if (str_contains($columnName, 'email')) {
    return $faker->email;
}

// Sequential number pattern
if (preg_match('/^[A-Z0-9\-_]+$/i', $sampleValue)) {
    $prefix = preg_replace('/\d+/', '', $sampleValue);
    return $prefix . str_pad($index, 3, '0', STR_PAD_LEFT);
}

// Price/currency pattern
if (str_contains($columnName, 'price') || str_contains($columnName, 'harga')) {
    return $faker->randomFloat(2, $floatValue * 0.5, $floatValue * 1.5);
}
```

### **3. Enhanced Security System**
**Progressive Punishment for Excessive Requests:**
```php
// Attack detection and response
if ($recordCount > 1000) {
    // 1. Log security incident
    Log::critical('POTENTIAL ATTACK: Excessive generate request', [
        'ip' => $clientIP,
        'user_agent' => $request->userAgent(),
        'record_count' => $recordCount
    ]);
    
    // 2. Progressive punishment
    $offenseCount = Cache::increment("offense_count_{$clientIP}");
    
    if ($offenseCount >= 3) {
        // ACTIVATE DEFENSE MODE
        $this->activateDefenseMode($clientIP, $request);
        return response('Access Denied', 403);
    }
    
    // 3. Waste attacker's time
    sleep(10);
    return back()->with('error', 'Request terlalu besar. Sistem security aktif.');
}
```

**Security Features:**
- ✅ **Rate Limiting**: Auto-block suspicious IPs
- ✅ **Request Monitoring**: Track and log all activities
- ✅ **Progressive Punishment**: Escalating responses to abuse
- ✅ **IP Blacklist**: Permanent ban for repeat offenders
- ✅ **Admin Alerts**: Email notifications for security incidents

### **4. Professional Print System**
**Print Layout Features:**
- 📄 **Clean Layout**: Professional print-ready format
- 📊 **Data Summary**: Total records and print timestamp
- 🎨 **Responsive Print**: Automatic page breaks and sizing
- 📱 **Mobile Print**: Optimized for mobile printing
- 🖨️ **Auto-Print**: Automatic print dialog on page load

**Print CSS:**
```css
@media print {
    body { margin: 0; }
    .no-print { display: none; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #ddd; padding: 8px; }
}
```

## 🔧 **TECHNICAL IMPLEMENTATION**

## 🚀 **INSTALLATION**

### **Requirements**
- PHP 8.2+
- Composer
- Node.js & NPM
- MySQL 8.0+

### **Setup Steps**

1. **Clone Repository**
```bash
git clone https://github.com/windri98/dashboard_dinamis.git
cd dashboard_dinamis
```

2. **Install Dependencies**
```bash
composer install
npm install && npm run build
```

3. **Environment Setup**
```bash
cp .env.example .env
php artisan key:generate
```

4. **Database Configuration**
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=dashboard_dinamis
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

5. **Run Migrations & Seeders**
```bash
php artisan migrate
php artisan db:seed
```

6. **Storage Link**
```bash
php artisan storage:link
```

7. **Start Development Server**
```bash
php artisan serve
```

## 👤 **DEFAULT LOGIN**

```
SuperAdmin:
- Username: admin
- Password: admin123

Regular User:
- Username: user
- Password: user123
```

## 📁 **PROJECT STRUCTURE**

```
dashboard_dinamis/
├── app/
│   ├── Http/Controllers/
│   │   ├── DashboardController.php (Main CRUD operations)
│   │   ├── RolesController.php (Role management)
│   │   ├── UserController.php (User management)
│   │   └── DynamicMenuController.php (Menu management)
│   ├── Models/
│   │   ├── User.php
│   │   ├── Roles.php
│   │   ├── Permission.php
│   │   ├── DynamicTable.php
│   │   └── DynamicMenu.php
│   └── Middleware/
│       └── CheckPermission.php
├── resources/
│   ├── views/
│   │   ├── dashboard/
│   │   │   ├── table.blade.php (Main table view)
│   │   │   ├── role/ (Role management views)
│   │   │   └── user/ (User management views)
│   │   └── partials/
│   │       └── sidebar.blade.php (Dynamic sidebar)
│   └── assets/
├── public/assets/dashboard/
│   ├── css/stylie.css (3,890+ lines modern CSS)
│   └── js/script.js (Interactive functionality)
└── routes/
    ├── web.php (Main routes)
    └── api.php (API endpoints)
```

## 🔧 **CONFIGURATION**

### **Permission Configuration**
```php
// In DatabaseSeeder or custom seeder
$actions = ['create', 'read', 'edit', 'delete'];
$menus = ['tables', 'users', 'roles', 'menus'];

foreach ($menus as $menu) {
    foreach ($actions as $action) {
        Permission::create([
            'menu_key' => $menu,
            'action_key' => $action
        ]);
    }
}
```

### **Theme Configuration**
```css
:root {
    --color-primary: #0E2954;
    --color-secondary: #1F6E8C;
    --color-accent: #48d1cc;
    /* 25+ CSS custom properties */
}

/* 6 Built-in Themes */
[data-theme="ocean"] { /* Ocean theme */ }
[data-theme="sunset"] { /* Sunset theme */ }
[data-theme="forest"] { /* Forest theme */ }
[data-theme="purple"] { /* Purple theme */ }
[data-theme="dark"] { /* Dark theme */ }
[data-theme="rose"] { /* Rose Gold theme */ }
```

## 🛡️ **SECURITY FEATURES**

- **CSRF Protection** on all forms
- **XSS Protection** with proper escaping
- **SQL Injection Prevention** via Eloquent ORM
- **File Upload Validation** with type restrictions
- **Permission-based Route Protection**
- **Input Sanitization** on all user inputs

## 📈 **PERFORMANCE OPTIMIZATIONS**

- **CSS Containment** for better rendering
- **Will-change properties** for smooth animations
- **Optimized database queries** with Eloquent relationships
- **Paginated results** to reduce memory usage
- **Lazy loading** for large datasets
- **Asset optimization** with Vite

## 🔄 **CHANGELOG - October 12, 2025**

### **✅ Major Updates**
- **Fixed CSS syntax errors** and optimized performance
- **Enhanced action buttons** with consistent design
- **Added View modal** for data preview
- **Improved responsive design** for mobile devices
- **Updated permission system** with better role management
- **Enhanced file upload** with preview functionality

### **🎨 UI/UX Improvements**
- **Modern card-based actions** replacing dropdown menus
- **Consistent button styling** across all tables
- **Enhanced hover effects** and animations
- **Better mobile responsiveness**
- **Dark mode auto-detection**

### **🔧 Technical Improvements**
- **Optimized CSS** (3,890+ lines with performance enhancements)
- **Fixed permission hierarchy** for better access control
- **Enhanced middleware** for route protection
- **Improved error handling** and validation
- **Better documentation** and code comments

## 📞 **SUPPORT**

Untuk support dan pertanyaan:
- **GitHub Issues**: [Create Issue](https://github.com/windri98/dashboard_dinamis/issues)
- **Email**: windrinofedri944@gmail.com
- **Documentation**: Coming soon

## 📄 **LICENSE**

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

---

**Built with ❤️ by windri98 | Last Updated: October 12, 2025**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

# dashboard_dinamis
