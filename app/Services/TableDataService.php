<?php

namespace App\Services;

use App\Models\DynamicTable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TableDataService
{
    protected $fileUploadService;

    public function __construct(FileUploadService $fileUploadService)
    {
        $this->fileUploadService = $fileUploadService;
    }

    /**
     * Store record to dynamic table
     */
    public function store(DynamicTable $dynamicTable, array $validatedData, Request $request)
    {
        $uploadedFiles = [];
        try {
            DB::beginTransaction();

            // Handle file uploads inside transaction
            $fileColumns = $dynamicTable->activeColumns->whereIn('type', ['file', 'image']);
            foreach ($fileColumns as $column) {
                $columnName = $column->column_name;
                if ($request->hasFile($columnName)) {
                    $uploadedFile = $this->fileUploadService->uploadFile(
                        $request->file($columnName),
                        $dynamicTable->table_name,
                        $columnName
                    );
                    $validatedData[$columnName] = basename($uploadedFile['path']);
                    $uploadedFiles[] = $uploadedFile;
                }
            }

            $insertData = array_filter($validatedData, function ($value) {
                return $value !== null && $value !== '';
            });

            $insertData['created_at'] = now();
            $insertData['updated_at'] = now();

            $result = DB::connection($dynamicTable->getConnectionName())->table($dynamicTable->table_name)->insert($insertData);

            DB::commit();

            return $result;
        } catch (\Exception $e) {
            DB::rollBack();

            // Cleanup newly uploaded files on rollback
            foreach ($uploadedFiles as $fileInfo) {
                $this->fileUploadService->deleteFile($fileInfo['path']);
            }

            Log::error('TableDataService Store Error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Update record in dynamic table
     */
    public function update(DynamicTable $dynamicTable, $id, array $validatedData, Request $request)
    {
        $uploadedFiles = [];
        $filesToDeleteOnCommit = [];
        try {
            DB::beginTransaction();

            $existingRecord = DB::connection($dynamicTable->getConnectionName())->table($dynamicTable->table_name)
                ->where('id', $id)
                ->first();

            if (!$existingRecord) {
                throw new \Exception('Data tidak ditemukan');
            }

            // Handle file uploads inside transaction
            $fileColumns = $dynamicTable->activeColumns->whereIn('type', ['file', 'image']);
            foreach ($fileColumns as $column) {
                $columnName = $column->column_name;
                if ($request->hasFile($columnName)) {
                    $uploadedFile = $this->fileUploadService->uploadFile(
                        $request->file($columnName),
                        $dynamicTable->table_name,
                        $columnName
                    );
                    $validatedData[$columnName] = basename($uploadedFile['path']);
                    $uploadedFiles[] = $uploadedFile;

                    // Track old file to delete on successful commit
                    if (isset($existingRecord->{$columnName})) {
                        $oldFile = $existingRecord->{$columnName};
                        if ($oldFile && !str_contains($oldFile, 'tmp')) {
                            $basePath = $column->type === 'image'
                                ? config('dynamic_tables.storage.image_path', 'uploads/images')
                                : config('dynamic_tables.storage.file_path', 'uploads/files');

                            $filesToDeleteOnCommit[] = $basePath . '/' . $oldFile;
                        }
                    }
                }
            }

            $updateData = [];
            foreach ($validatedData as $key => $value) {
                $column = $dynamicTable->activeColumns->where('column_name', $key)->first();

                if ($column && !$column->is_required && ($value === null || $value === '')) {
                    $updateData[$key] = null;
                } elseif ($value !== null && $value !== '') {
                    $updateData[$key] = $value;
                }
            }

            $updateData['updated_at'] = now();

            $result = DB::connection($dynamicTable->getConnectionName())->table($dynamicTable->table_name)
                ->where('id', $id)
                ->update($updateData);

            DB::commit();

            // Commit succeeded! Delete old files safely
            foreach ($filesToDeleteOnCommit as $oldFilePath) {
                $this->fileUploadService->deleteFile($oldFilePath);
            }

            return $result;
        } catch (\Exception $e) {
            DB::rollBack();

            // Delete newly uploaded files on rollback
            foreach ($uploadedFiles as $fileInfo) {
                $this->fileUploadService->deleteFile($fileInfo['path']);
            }

            Log::error('TableDataService Update Error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Delete record from dynamic table
     */
    public function delete(DynamicTable $dynamicTable, $id)
    {
        try {
            DB::beginTransaction();

            $existingRecord = DB::connection($dynamicTable->getConnectionName())->table($dynamicTable->table_name)
                ->where('id', $id)
                ->first();

            if ($existingRecord) {
                // Find files associated with the record
                $fileColumns = $dynamicTable->activeColumns->whereIn('type', ['file', 'image']);
                $filesToDelete = [];
                foreach ($fileColumns as $column) {
                    $columnName = $column->column_name;
                    if (isset($existingRecord->{$columnName})) {
                        $file = $existingRecord->{$columnName};
                        if ($file && !str_contains($file, 'tmp')) {
                            $basePath = $column->type === 'image'
                                ? config('dynamic_tables.storage.image_path', 'uploads/images')
                                : config('dynamic_tables.storage.file_path', 'uploads/files');
                            $filesToDelete[] = $basePath . '/' . $file;
                        }
                    }
                }

                $deleted = DB::connection($dynamicTable->getConnectionName())->table($dynamicTable->table_name)
                    ->where('id', $id)
                    ->delete();

                DB::commit();

                // Delete files physically after successful commit
                foreach ($filesToDelete as $filePath) {
                    $this->fileUploadService->deleteFile($filePath);
                }

                return $deleted;
            }

            DB::commit();

            return false;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('TableDataService Delete Error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Bulk delete records from dynamic table
     */
    public function bulkDelete(DynamicTable $dynamicTable, array $ids)
    {
        try {
            DB::beginTransaction();

            $records = DB::connection($dynamicTable->getConnectionName())->table($dynamicTable->table_name)
                ->whereIn('id', $ids)
                ->get();

            $filesToDelete = [];
            $fileColumns = $dynamicTable->activeColumns->whereIn('type', ['file', 'image']);

            foreach ($records as $existingRecord) {
                foreach ($fileColumns as $column) {
                    $columnName = $column->column_name;
                    if (isset($existingRecord->{$columnName})) {
                        $file = $existingRecord->{$columnName};
                        if ($file && !str_contains($file, 'tmp')) {
                            $basePath = $column->type === 'image'
                                ? config('dynamic_tables.storage.image_path', 'uploads/images')
                                : config('dynamic_tables.storage.file_path', 'uploads/files');
                            $filesToDelete[] = $basePath . '/' . $file;
                        }
                    }
                }
            }

            $deletedCount = DB::connection($dynamicTable->getConnectionName())->table($dynamicTable->table_name)
                ->whereIn('id', $ids)
                ->delete();

            DB::commit();

            // Delete files physically after successful commit
            foreach ($filesToDelete as $filePath) {
                $this->fileUploadService->deleteFile($filePath);
            }

            return $deletedCount;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('TableDataService Bulk Delete Error: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Internal helper to handle file uploads
     */
    protected function handleFileUploads(DynamicTable $dynamicTable, Request $request, array $data, $existingRecord = null)
    {
        $fileColumns = $dynamicTable->activeColumns->whereIn('type', ['file', 'image']);

        foreach ($fileColumns as $column) {
            $columnName = $column->column_name;
            if ($request->hasFile($columnName)) {
                try {
                    // Delete old file if updating
                    if ($existingRecord && isset($existingRecord->{$columnName})) {
                        $oldFile = $existingRecord->{$columnName};
                        if ($oldFile && !str_contains($oldFile, 'tmp')) {
                            // The oldFile is just the basename in this system, so we need the full path
                            $basePath = $column->type === 'image'
                                ? config('dynamic_tables.storage.image_path', 'uploads/images')
                                : config('dynamic_tables.storage.file_path', 'uploads/files');

                            $oldFilePath = $basePath . '/' . $oldFile;
                            $this->fileUploadService->deleteFile($oldFilePath);
                        }
                    }

                    // Upload new file
                    $uploadedFile = $this->fileUploadService->uploadFile(
                        $request->file($columnName),
                        $dynamicTable->table_name,
                        $columnName
                    );
                    $data[$columnName] = basename($uploadedFile['path']);
                } catch (\Exception $e) {
                    Log::error("File upload error in service for {$columnName}: " . $e->getMessage());
                    throw $e;
                }
            }
        }

        return $data;
    }

    /**
     * Build validation rules dynamically
     */
    public function buildValidationRules(DynamicTable $dynamicTable)
    {
        $rules = [];

        foreach ($dynamicTable->activeColumns as $column) {
            if (in_array($column->column_name, ['id', 'created_at', 'updated_at'])) {
                continue;
            }

            $columnRules = [];

            if ($column->is_required) {
                $columnRules[] = 'required';
            } else {
                $columnRules[] = 'nullable';
            }

            switch ($column->type) {
                case 'string':
                    $columnRules[] = 'string|max:255';
                    break;
                case 'text':
                    $columnRules[] = 'string';
                    break;
                case 'integer':
                    $columnRules[] = 'integer';
                    break;
                case 'decimal':
                    $columnRules[] = 'numeric';
                    break;
                case 'date':
                case 'datetime':
                case 'timestamp':
                    $columnRules[] = 'date';
                    break;
                case 'boolean':
                    $columnRules[] = 'boolean';
                    break;
                case 'file':
                    $columnRules[] = 'file|mimes:pdf,doc,docx,xls,xlsx,txt,zip,rar|max:10240';
                    break;
                case 'image':
                    $columnRules[] = 'image|mimes:jpeg,jpg,png,gif,webp|max:5120';
                    break;
                case 'select':
                case 'radio':
                case 'checkbox':
                case 'enum':
                    if (isset($column->options['values']) && is_array($column->options['values'])) {
                        $columnRules[] = 'in:' . implode(',', $column->options['values']);
                    }
                    break;
            }

            $rules[$column->column_name] = implode('|', $columnRules);
        }

        return $rules;
    }
}
