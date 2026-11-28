<?php

namespace App\Http\Middleware;

use App\Services\ApiKeyService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiKey
{
    public function __construct(private readonly ApiKeyService $keys) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if ($token === null || $token === '') {
            return $this->unauthorized('A Bearer API key is required.');
        }

        $key = $this->keys->authenticate($token);

        if ($key === null) {
            return $this->unauthorized('The API key is invalid, expired, or revoked.');
        }

        $actor = $key->creator;

        if ($actor === null || ! $actor->is_active) {
            return $this->unauthorized('The API key owner is not active.');
        }

        $request->attributes->set('api_key', $key);
        $request->attributes->set('api_actor', $actor);
        $request->setUserResolver(fn () => $actor);

        return $next($request);
    }

    private function unauthorized(string $message): Response
    {
        return response()->json([
            'message' => $message,
            'errors' => (object) [],
        ], 401, ['WWW-Authenticate' => 'Bearer']);
    }
}
