<?php

namespace App\Observers;

use App\Models\AuditLog;

/**
 * Observer to automatically log changes to models
 */
class AuditObserver
{
    /**
     * Handle the model created event.
     */
    public function created($model): void
    {
        $this->logChange($model, 'create', null, $model->toArray());
    }

    /**
     * Handle the model updated event.
     */
    public function updated($model): void
    {
        $changes = [];
        $original = $model->getOriginal();

        foreach ($model->getAttributes() as $key => $value) {
            if ($original[$key] ?? $value !== null) {
                $changes[$key] = [
                    'old' => $original[$key] ?? null,
                    'new' => $value,
                ];
            }
        }

        if (! empty($changes)) {
            $this->logChange($model, 'update', $original, $model->toArray(), $changes);
        }
    }

    /**
     * Handle the model deleted event.
     */
    public function deleted($model): void
    {
        $this->logChange($model, 'delete', $model->toArray(), null);
    }

    /**
     * Handle the model restored event.
     */
    public function restored($model): void
    {
        $this->logChange($model, 'restore', null, $model->toArray());
    }

    /**
     * Log a change to the audit logs table
     */
    private function logChange($model, string $action, $oldValues, $newValues, $changes = null): void
    {
        if (! auth()->check()) {
            return;
        }

        $user = auth()->user();
        $companyId = $user->company_id ?? null;

        try {
            AuditLog::create([
                'company_id' => $companyId,
                'user_id' => $user->id,
                'model_type' => get_class($model),
                'model_id' => $model->id,
                'action' => $action,
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'changes' => $changes,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'method' => request()->method(),
                'path' => request()->path(),
            ]);
        } catch (\Exception $e) {
            // Log error but don't break the application
            \Log::error('Audit logging failed: '.$e->getMessage());
        }
    }
}
