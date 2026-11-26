<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDynamicTableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Use policy or middleware for authorization
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'database_connection_id' => 'required|exists:database_connections,id',
            'creation_mode' => 'required|in:new,existing',
            'table_name' => 'required_if:creation_mode,existing|nullable|string|max:255',
        ];
    }
}
