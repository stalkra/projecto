<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireApiScope
{
    public function handle(Request $request, Closure $next, string ...$scopes): Response
    {
        /** @var ApiKey|null $key */
        $key = $request->attributes->get('api_key');

        if ($key === null) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if ($scopes !== [] && ! $key->hasAnyScope($scopes)) {
            return response()->json([
                'message' => 'This API key does not have the required scope: '.implode(' or ', $scopes).'.',
                'errors' => (object) [],
            ], 403);
        }

        return $next($request);
    }
}
