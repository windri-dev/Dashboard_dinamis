<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'dynamic_menu_id' => 'required|exists:dynamic_menus,id',
            'name' => 'required|string|max:255',
            'icon' => 'required|string|max:255',
            'link_type' => 'required|in:table,route,url',
            'link_value' => 'required|string|max:255',
            'permission_key' => 'nullable|string|max:255',
            'order' => 'required|integer|min:0',
            'is_active' => 'boolean',
        ];
    }

    protected function prepareForValidation()
    {
        if ($this->link_type === 'url' && str_starts_with($this->link_value, 'http://')) {
            $this->merge([
                'link_value' => str_replace('http://', 'https://', $this->link_value),
            ]);
        }
    }
}
