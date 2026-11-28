<?php

namespace App\Http\Middleware;

use App\Services\ActorResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActor
{
    public function __construct(private readonly ActorResolver $actors) {}

    public function handle(Request $request, Closure $next): Response
    {
        $actor = $this->actors->current();

        if ($actor === null) {
            if ($request->expectsJson()) {
                abort(401, 'No acting user. Select a user or sign in.');
            }

            return redirect()->guest(route('acting.select'));
        }

        $request->attributes->set('actor', $actor);
        $request->setUserResolver(fn () => $actor);

        return $next($request);
    }
}
