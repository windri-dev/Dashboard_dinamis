<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $roleId = $this->route('id'); // For update case

        return [
            'role' => [
                'required',
                'string',
                'max:255',
                'unique:roles,role,'.$roleId,
                function ($attribute, $value, $fail) {
                    $reserved = ['superadmin', 'super admin', 'owner', 'admin'];
                    if (in_array(strtolower($value), $reserved)) {
                        $fail('Nama role "'.$value.'" dilarang karena merupakan nama cadangan sistem.');
                    }
                },
            ],
            'permissions' => 'array',
            'permissions.*' => 'exists:permissions,id',
        ];
    }
}
