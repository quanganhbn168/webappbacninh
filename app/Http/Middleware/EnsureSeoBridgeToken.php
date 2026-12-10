<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards /api/seo-bridge/v1/* with a dedicated bearer token.
 * Refuses all requests with 503 until SEO_BRIDGE_TOKEN is configured.
 */
final class EnsureSeoBridgeToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.seo_bridge.token', '');

        if ($expected === '') {
            return response()->json([
                'message' => 'SEO Bridge API đang tắt: cần cấu hình SEO_BRIDGE_TOKEN trong .env.',
            ], 503);
        }

        $provided = (string) $request->bearerToken();

        if ($provided === '' || ! hash_equals($expected, $provided)) {
            return response()->json([
                'message' => 'Token xác thực SEO Bridge không hợp lệ.',
            ], 401);
        }

        return $next($request);
    }
}
