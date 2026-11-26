<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTableColumnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'type' => 'required|string|max:100',
            'is_required' => 'boolean',
            'is_searchable' => 'boolean',
            'is_sortable' => 'boolean',
            'show_in_list' => 'boolean',
            'order' => 'required|integer|min:0',
            'is_active' => 'boolean',
            'options' => 'nullable|array',
            'options.values' => 'required_if:type,enum,select,radio,checkbox|array|min:1',
            'options.values.*' => 'required_with:options.values|string|max:255',
        ];
    }
}
