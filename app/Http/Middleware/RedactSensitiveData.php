<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedactSensitiveData
{
    /**
     * Sensitive keys that should be redacted from logs
     */
    protected $sensitiveKeys = [
        'password',
        'api_key',
        'api_token',
        'secret',
        'token',
        'auth',
        'authorization',
        'credit_card',
        'cvv',
        'ssn',
        'private_key',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Redact sensitive input data
        $data = $request->all();
        $this->redactSensitiveData($data);

        return $next($request);
    }

    /**
     * Recursively redact sensitive keys from array
     */
    protected function redactSensitiveData(array &$data): void
    {
        foreach ($data as $key => &$value) {
            if ($this->isSensitiveKey($key)) {
                $value = '***REDACTED***';
            } elseif (is_array($value)) {
                $this->redactSensitiveData($value);
            }
        }
    }

    /**
     * Check if a key is sensitive
     */
    protected function isSensitiveKey(string $key): bool
    {
        foreach ($this->sensitiveKeys as $sensitiveKey) {
            if (stripos($key, $sensitiveKey) !== false) {
                return true;
            }
        }

        return false;
    }
}
