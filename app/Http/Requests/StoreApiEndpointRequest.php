<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreApiEndpointRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $endpointId = $this->route('apiEndpoint') ? $this->route('apiEndpoint')->id : null;

        return [
            'name' => 'required|string|max:100',
            'slug' => 'required|string|max:100|unique:api_endpoints,slug,'.$endpointId,
            'endpoint' => [
                'required',
                'string',
                'max:255',
                Rule::unique('api_endpoints')->where(function ($query) use ($endpointId) {
                    return $query->where('method', $this->method)
                        ->where('id', '!=', $endpointId);
                }),
            ],
            'method' => 'required|in:GET,POST,PUT,DELETE',
            'table_name' => 'required|string|exists:dynamic_tables,table_name',
            'permission_id' => 'nullable|exists:permissions,id',
            'is_active' => 'boolean',
            'use_ip_restriction' => 'boolean',
            'ip_whitelist' => 'nullable|string',
            'ip_blacklist' => 'nullable|string',
            'use_rate_limit' => 'boolean',
            'rate_limit_max' => 'required_if:use_rate_limit,1|nullable|integer|min:1',
            'rate_limit_period' => 'required_if:use_rate_limit,1|nullable|integer|min:1',
            'allowed_columns' => 'nullable|array',
            'pagination_settings' => 'nullable|array',
            'description' => 'nullable|string',
        ];
    }
}
