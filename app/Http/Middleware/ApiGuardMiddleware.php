<?php

namespace App\Http\Middleware;

use App\Models\ApiAccessLog;
use App\Models\ApiEndpoint;
use App\Models\ApiRateLimit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiGuardMiddleware
{
    public function handle(Request $request, Closure $next, $apiEndpointId = null): Response
    {
        $startTime = microtime(true);
        $clientIP = $this->getClientIP($request);

        // 0. Resolve Endpoint and potential ID value
        $rawPath = $request->path(); // e.g., "api/v1/resource/1"

        // Strip common prefixes: "api/" and optional version like "v1/"
        $cleanPath = preg_replace('/^api\//', '', $rawPath);
        $cleanPath = preg_replace('/^v\d+\//', '', $cleanPath); // Strip v1, v2, etc.

        $method = $request->method();

        $apiEndpoint = null;
        $idValue = null;

        // Try candidates for endpoint lookup
        // We prioritize the clean path (resource name)
        $pathCandidates = [$cleanPath, $rawPath];

        foreach ($pathCandidates as $pathCandidate) {
            // Try exact match
            $apiEndpoint = ApiEndpoint::byEndpoint($pathCandidate, $method)->first();
            if ($apiEndpoint) {
                break;
            }

            // Try matching with ID (remove last segment)
            $segments = explode('/', $pathCandidate);
            if (count($segments) > 1) {
                $lastSegment = array_pop($segments);
                $parentPath = implode('/', $segments);

                $apiEndpoint = ApiEndpoint::byEndpoint($parentPath, $method)->first();
                if ($apiEndpoint) {
                    $idValue = $lastSegment;
                    break;
                }
            }
        }

        if (! $apiEndpoint) {
            abort(404);
        }

        $apiEndpointId = $apiEndpoint->id;
        $request->attributes->set('api_endpoint_id_value', $idValue);

        if (! $apiEndpoint->is_active) {
            abort(404);
        }

        // 1b. Cek apakah Tabel Dinamis aktif (jika terhubung ke tabel dinamis)
        if ($apiEndpoint->table_name) {
            $dynamicTable = \App\Models\DynamicTable::where('table_name', $apiEndpoint->table_name)->first();
            if ($dynamicTable && ! $dynamicTable->is_active) {
                abort(404);
            }
        }

        // Debug log untuk pengecekan IP Restriction
        \Log::info('API IP Restriction Check', [
            'client_ip' => $clientIP,
            'whitelist' => $apiEndpoint->ip_whitelist,
            'blacklist' => $apiEndpoint->ip_blacklist,
            'use_ip_restriction' => $apiEndpoint->use_ip_restriction,
            'REMOTE_ADDR' => $request->server('REMOTE_ADDR'),
            'HTTP_X_FORWARDED_FOR' => $request->server('HTTP_X_FORWARDED_FOR'),
            'X-Forwarded-For' => $request->header('X-Forwarded-For'),
            'X-Real-IP' => $request->header('X-Real-IP'),
        ]);

        // 2. Cek IP Blacklist
        if ($this->isIPBlacklisted($apiEndpoint, $clientIP)) {
            abort(404);
        }

        // 3. Cek IP Whitelist
        if ($apiEndpoint->use_ip_restriction) {
            if (! $this->isIPWhitelisted($apiEndpoint, $clientIP)) {
                abort(404);
            }
        }

        // 4. Cek Rate Limiting (Isolasi murni berbasis IP)
        if ($apiEndpoint->use_rate_limit) {
            $rateLimitCheck = $this->checkRateLimit($apiEndpoint, $clientIP);

            if (! $rateLimitCheck['allowed']) {
                return $this->denyAccess(
                    'Rate limit exceeded untuk koneksi ini. Coba lagi dalam '.$rateLimitCheck['retry_after'].' detik',
                    $apiEndpointId,
                    $clientIP,
                    $request,
                    $startTime,
                    429
                );
            }
        }

        // 5. Log akses yang berhasil
        $this->logAccess(
            $apiEndpointId,
            $clientIP,
            $request,
            true,
            null,
            $startTime,
            200
        );

        // Attach model to request for later use in traits/controllers
        $request->attributes->set('api_endpoint_model', $apiEndpoint);

        // Lanjutkan request
        $response = $next($request);

        return $response;
    }

    private function isIPBlacklisted(ApiEndpoint $api, string $clientIP): bool
    {
        if (empty($api->ip_blacklist)) {
            return false;
        }

        return $this->ipInList($clientIP, $api->ip_blacklist);
    }

    private function isIPWhitelisted(ApiEndpoint $api, string $clientIP): bool
    {
        if (empty($api->ip_whitelist)) {
            return false;
        }

        return $this->ipInList($clientIP, $api->ip_whitelist);
    }

    private function ipInList(string $ip, array $list): bool
    {
        foreach ($list as $range) {
            $range = trim($range);

            // CIDR notation
            if (strpos($range, '/') !== false) {
                if ($this->ipInRange($ip, $range)) {
                    return true;
                }
            } else {
                if ($ip === $range) {
                    return true;
                }
            }
        }

        return false;
    }

    private function ipInRange(string $ip, string $range): bool
    {
        [$subnet, $mask] = explode('/', $range);
        $ip_long = ip2long($ip);
        $subnet_long = ip2long($subnet);
        $mask_long = -1 << (32 - (int) $mask);

        return ($ip_long & $mask_long) === ($subnet_long & $mask_long);
    }

    private function checkRateLimit(ApiEndpoint $api, string $clientIP): array
    {
        $now = now();

        // Cari atau buat rate limit record - UNIK: (endpoint_id + ip_address)
        // Menjamin isolasi per IP secara otomatis.
        $rateLimit = ApiRateLimit::firstOrCreate(
            [
                'api_endpoint_id' => $api->id,
                'ip_address' => $clientIP,
            ],
            [
                'request_count' => 0,
                'window_start' => $now,
            ]
        );

        $windowAge = $now->diffInSeconds($rateLimit->window_start);

        // Reset window jika sudah lewat periode
        if ($windowAge >= $api->rate_limit_period) {
            $rateLimit->update([
                'request_count' => 1,
                'window_start' => $now,
            ]);

            return ['allowed' => true];
        }

        // Cek apakah sudah melebihi limit
        if ($rateLimit->request_count >= $api->rate_limit_max) {
            $retryAfter = $api->rate_limit_period - $windowAge;

            return [
                'allowed' => false,
                'retry_after' => $retryAfter,
            ];
        }

        // Increment counter
        $rateLimit->increment('request_count');

        return ['allowed' => true];
    }

    private function getClientIP(Request $request): string
    {
        $ipKeys = [
            'HTTP_CF_CONNECTING_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_REAL_IP',
        ];

        foreach ($ipKeys as $key) {
            if ($request->server($key)) {
                $ip = $request->server($key);

                if (strpos($ip, ',') !== false) {
                    $ip = trim(explode(',', $ip)[0]);
                }

                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }

        return $request->ip();
    }

    private function logAccess(
        int $apiEndpointId,
        string $clientIP,
        Request $request,
        bool $granted,
        ?string $blockReason,
        float $startTime,
        int $httpStatus = 200
    ): void {
        $executionTime = microtime(true) - $startTime;

        ApiAccessLog::create([
            'api_endpoint_id' => $apiEndpointId,
            'ip_address' => $clientIP,
            'user_agent' => $request->userAgent(),
            'request_method' => $request->method(),
            'request_uri' => $request->fullUrl(),
            'request_payload' => $request->all(),
            'response_status' => $httpStatus,
            'access_granted' => $granted,
            'block_reason' => $blockReason,
            'execution_time' => $executionTime,
        ]);
    }

    private function denyAccess(
        string $reason,
        ?int $apiEndpointId,
        string $clientIP,
        Request $request,
        float $startTime,
        int $httpStatus = 403
    ): Response {
        if ($apiEndpointId) {
            $this->logAccess(
                $apiEndpointId,
                $clientIP,
                $request,
                false,
                $reason,
                $startTime,
                $httpStatus
            );
        }

        return response()->json([
            'error' => $reason,
        ], $httpStatus);
    }
}
