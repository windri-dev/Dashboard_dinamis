<?php

namespace App\Http\Requests;

use App\Models\DynamicTable;
use App\Services\TableDataService;
use Illuminate\Foundation\Http\FormRequest;

class StoreTableDataRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Authorization is handled in the controller/middleware for now
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $tableId = $this->route('tableId');
        $dynamicTable = DynamicTable::with('activeColumns')->findOrFail($tableId);

        $tableDataService = app(TableDataService::class);

        return $tableDataService->buildValidationRules($dynamicTable);
    }
}
