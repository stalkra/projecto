<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\TicketQuery;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BacklogController extends Controller
{
    public function __construct(private readonly TicketQuery $tickets) {}

    public function index(Request $request, Project $project): View
    {
        $actor = $request->user();
        abort_unless($actor->can('view', $project), 403);

        $query = $project->tickets()
            ->with(['assignee', 'labels', 'parent'])
            ->whereNull('sprint_id')
            ->whereNull('archived_at');

        $this->tickets->apply($query, array_merge(
            $request->only(['search', 'status', 'type', 'priority', 'assignee']),
            ['archived' => '0'],
        ));

        $tickets = $query->orderByDesc('priority')->orderBy('number')->paginate(25)->withQueryString();

        $statusCounts = $project->tickets()
            ->whereNull('sprint_id')
            ->whereNull('archived_at')
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('backlog.index', [
            'project' => $project,
            'tickets' => $tickets,
            'statusCounts' => $statusCounts,
            'members' => $project->members()->orderBy('name')->get(),
            'sprints' => $project->sprints()->active()->orderBy('position')->get(),
            'canCreate' => $actor->can('createTicket', $project),
        ]);
    }
}
