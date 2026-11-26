<?php

namespace App\Http\Requests;

use App\Models\DynamicTable;
use App\Services\TableDataService;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTableDataRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $tableId = $this->route('table'); // Note: 'table' is used in update route
        $dynamicTable = DynamicTable::with('activeColumns')->findOrFail($tableId);

        $tableDataService = app(TableDataService::class);

        return $tableDataService->buildValidationRules($dynamicTable);
    }
}
