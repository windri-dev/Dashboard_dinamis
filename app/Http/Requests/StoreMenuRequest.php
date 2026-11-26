<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $menuId = $this->route('dynamicMenu') ? $this->route('dynamicMenu')->id : null;

        return [
            'name' => 'required|string|max:255|unique:dynamic_menus,name,'.$menuId,
            'icon' => 'required|string|max:255',
            'permission_key' => 'nullable|string|max:255|unique:dynamic_menus,permission_key,'.$menuId,
            'category' => 'required|in:main,settings',
            'order' => 'required|integer|min:0',
            'is_active' => 'boolean',
        ];
    }
}
