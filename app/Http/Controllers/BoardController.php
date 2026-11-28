<?php

namespace App\Http\Controllers;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\TicketType;
use App\Models\Project;
use App\Services\TicketQuery;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BoardController extends Controller
{
    public function __construct(private readonly TicketQuery $tickets) {}

    public function show(Request $request, Project $project): View
    {
        $actor = $request->user();
        abort_unless($actor->can('view', $project), 403);

        $filters = $request->only(['search', 'assignee', 'priority', 'sprint', 'type']);

        $columns = $this->tickets->board($project, $filters);

        return view('board.show', [
            'project' => $project,
            'columns' => $columns,
            'filters' => $filters,
            'members' => $project->members()->orderBy('name')->get(),
            'sprints' => $project->sprints()->active()->orderBy('position')->get(),
            'statuses' => TicketStatus::cases(),
            'priorities' => TicketPriority::cases(),
            'types' => TicketType::cases(),
            'canChangeStatus' => $actor->roleFor($project)?->canChangeStatus() ?? false,
            'canCreate' => $actor->can('createTicket', $project),
        ]);
    }
}
