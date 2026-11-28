<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use App\Models\ApiRequestLog;
use App\Models\Ticket;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class LogApiRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        try {
            /** @var ApiKey|null $key */
            $key = $request->attributes->get('api_key');
            /** @var User|null $actor */
            $actor = $request->attributes->get('api_actor');

            $ticket = $request->route('ticket');

            ApiRequestLog::create([
                'api_key_id' => $key?->id,
                'user_id' => $actor?->id,
                'method' => $request->method(),
                'path' => '/'.ltrim($request->path(), '/'),
                'status_code' => $response->getStatusCode(),
                'ip' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
                'ticket_id' => $ticket instanceof Ticket ? $ticket->id : null,
                'created_at' => now(),
            ]);
        } catch (Throwable) {
            // Audit logging must never break an API response.
        }
    }
}
