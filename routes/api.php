<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Version 1 API Group
Route::prefix('v1')->group(function () {

    // CSV Export Routes
    Route::prefix('export')->group(function () {
        Route::post('/all', [\App\Http\Controllers\Api\CsvExportController::class, 'exportAll']);
        Route::post('/{tableName}', [\App\Http\Controllers\Api\CsvExportController::class, 'exportTable']);
        Route::get('/list', [\App\Http\Controllers\Api\CsvExportController::class, 'listExports']);
        Route::get('/download/{filename}', [\App\Http\Controllers\Api\CsvExportController::class, 'download']);
        Route::post('/cleanup', [\App\Http\Controllers\Api\CsvExportController::class, 'cleanup']);
    });

    // Versioned Dynamic API Routes (catch-all)
    Route::middleware(['api.guard', 'throttle:api'])->group(function () {
        Route::any('{any}', function (Illuminate\Http\Request $request, $any) {
            $apiModel = $request->attributes->get('api_endpoint_model');
            if (! $apiModel) {
                abort(404);
            }

            $idValue = $request->attributes->get('api_endpoint_id_value');
            $controller = app(\App\Http\Controllers\Api\BaseDynamicController::class);

            $method = $request->method();

            if ($idValue !== null) {
                return match ($method) {
                    'GET' => $controller->show($request, $idValue),
                    'PUT', 'PATCH' => $controller->update($request, $idValue),
                    'DELETE' => $controller->destroy($request, $idValue),
                    default => abort(405),
                };
            } else {
                return match ($method) {
                    'GET' => $controller->index($request),
                    'POST' => $controller->store($request),
                    default => abort(405),
                };
            }
        })->where('any', '.*');
    });
});
