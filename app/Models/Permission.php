<?php

namespace App\Models;

use App\Traits\HasCompany;
use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    use HasCompany;

    protected $table = 'permissions';

    protected $fillable = [
        'company_id',
        'role_id',
        'menu_id',
        'menu_item_id',
        'action_id',
    ];

    // Relationships
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function role()
    {
        return $this->belongsTo(Roles::class, 'role_id');
    }

    public function menu()
    {
        return $this->belongsTo(DynamicMenu::class, 'menu_id');
    }

    public function menuItem()
    {
        return $this->belongsTo(DynamicMenuItem::class, 'menu_item_id');
    }

    public function action()
    {
        return $this->belongsTo(Action::class, 'action_id');
    }
}
