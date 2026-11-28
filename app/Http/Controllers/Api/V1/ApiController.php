<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\ApiKey;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;

abstract class ApiController
{
    protected function actor(Request $request): User
    {
        /** @var User|null $actor */
        $actor = $request->attributes->get('api_actor');

        abort_if($actor === null, 401, 'Unauthenticated.');

        return $actor;
    }

    protected function apiKey(Request $request): ApiKey
    {
        /** @var ApiKey|null $key */
        $key = $request->attributes->get('api_key');

        abort_if($key === null, 401, 'Unauthenticated.');

        return $key;
    }

    protected function ensureProjectAccess(Request $request, Project $project): void
    {
        $key = $this->apiKey($request);

        if ($key->project_id !== null && $key->project_id !== $project->id) {
            abort(404, 'Resource not found.');
        }

        abort_unless($this->actor($request)->can('view', $project), 403, 'You do not have access to this project.');
    }

    protected function ensureTicketAccess(Request $request, Ticket $ticket): void
    {
        $key = $this->apiKey($request);

        if ($key->project_id !== null && $key->project_id !== $ticket->project_id) {
            abort(404, 'Resource not found.');
        }

        abort_unless($this->actor($request)->can('view', $ticket), 403, 'You do not have access to this ticket.');
    }
}
