<?php

namespace App\Http\Controllers;

use App\Enums\SprintStatus;
use App\Http\Requests\StoreSprintRequest;
use App\Http\Requests\UpdateSprintRequest;
use App\Models\Project;
use App\Models\Sprint;
use App\Services\SprintService;
use App\Services\TicketQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SprintController extends Controller
{
    public function __construct(
        private readonly SprintService $sprints,
        private readonly TicketQuery $tickets,
    ) {}

    public function index(Request $request, Project $project): View
    {
        $actor = $request->user();
        abort_unless($actor->can('view', $project), 403);

        $archived = $request->boolean('archived');

        $sprints = $project->sprints()
            ->when($archived, fn ($query) => $query->whereNotNull('archived_at'), fn ($query) => $query->active())
            ->withCount([
                'tickets as tickets_count' => fn ($query) => $query->whereNull('archived_at'),
                'tickets as closed_count' => fn ($query) => $query->where('status', 'closed'),
            ])
            ->orderBy('position')
            ->get();

        return view('sprints.index', [
            'project' => $project,
            'sprints' => $sprints,
            'archived' => $archived,
            'canManage' => $actor->can('manageSprints', $project),
            'statuses' => SprintStatus::options(),
        ]);
    }

    public function store(StoreSprintRequest $request, Project $project): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('manageSprints', $project), 403);

        $sprint = $this->sprints->create($project, $request->validated());

        return redirect()->route('projects.sprints.show', [$project, $sprint])
            ->with('success', 'Sprint created.');
    }

    public function show(Request $request, Project $project, Sprint $sprint): View
    {
        $actor = $request->user();
        abort_unless($actor->can('view', $project), 403);
        abort_unless($sprint->project_id === $project->id, 404);

        $query = $sprint->tickets()->with(['assignee', 'labels', 'parent'])->whereNull('archived_at');
        $this->tickets->apply($query, array_merge($request->only(['search', 'status', 'type', 'priority', 'assignee']), ['archived' => '0']));

        $tickets = $query->orderByDesc('priority')->orderBy('number')->paginate(25)->withQueryString();

        $counts = $sprint->tickets()
            ->whereNull('archived_at')
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('sprints.show', [
            'project' => $project,
            'sprint' => $sprint,
            'tickets' => $tickets,
            'counts' => $counts,
            'members' => $project->members()->orderBy('name')->get(),
            'canManage' => $actor->can('manageSprints', $project),
            'canCreate' => $actor->can('createTicket', $project),
        ]);
    }

    public function update(UpdateSprintRequest $request, Project $project, Sprint $sprint): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('manageSprints', $project), 403);
        abort_unless($sprint->project_id === $project->id, 404);

        $this->sprints->update($sprint, $request->validated());

        return back()->with('success', 'Sprint updated.');
    }

    public function archive(Request $request, Project $project, Sprint $sprint): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('manageSprints', $project), 403);
        abort_unless($sprint->project_id === $project->id, 404);

        $this->sprints->archive($sprint);

        return redirect()->route('projects.sprints.index', $project)->with('success', 'Sprint archived.');
    }
}
