<?php

namespace App\Models;

use App\Traits\HasCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class DynamicTable extends Model
{
    use HasCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'name',
        'table_name',
        'permission_key',
        'database_connection_id',
        'description',
        'options',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'options' => 'array',
    ];

    // Relationships
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function columns()
    {
        return $this->hasMany(TableColumn::class)->orderBy('order');
    }

    public function activeColumns()
    {
        return $this->hasMany(TableColumn::class)
            ->where('is_active', true)
            ->orderBy('order');
    }

    public function menuItems()
    {
        return $this->hasMany(DynamicMenuItem::class, 'link_value')
            ->where('link_type', 'table');
    }

    public function databaseConnection()
    {
        return $this->belongsTo(DatabaseConnection::class, 'database_connection_id');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Methods
    public function getConnectionName()
    {
        if ($this->database_connection_id && $this->databaseConnection) {
            return $this->databaseConnection->setAsActive();
        }

        return config('database.default');
    }

    public function tableExists()
    {
        return Schema::connection($this->getConnectionName())->hasTable($this->table_name);
    }

    public function getIsUsedAttribute()
    {
        return $this->menuItems()->exists();
    }
}
