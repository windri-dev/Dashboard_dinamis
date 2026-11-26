<?php

namespace App\Http\Middleware;

use App\Models\ApiEndpoint;
use Closure;
use Illuminate\Http\Request;

class ApiIpRestriction
{
    public function handle(Request $request, Closure $next)
    {
        // Dapatkan endpoint dan method dari request
        $endpoint = $request->route()->uri();
        $method = $request->method();

        // Cari endpoint di database
        $api = ApiEndpoint::where('endpoint', $endpoint)
            ->where('method', $method)
            ->first();

        if ($api && $api->use_ip_restriction) {
            $clientIp = $request->ip();
            $whitelist = $api->ip_whitelist ?? [];
            $blacklist = $api->ip_blacklist ?? [];

            // Jika IP ada di blacklist, langsung block
            if (in_array($clientIp, $blacklist)) {
                abort(403, 'IP Anda diblokir');
            }
            // Jika whitelist tidak kosong dan IP tidak ada di whitelist, block
            if (! empty($whitelist) && ! in_array($clientIp, $whitelist)) {
                abort(403, 'IP Anda tidak diizinkan');
            }
        }

        return $next($request);
    }
}
