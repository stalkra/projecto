<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\Project;
use App\Models\TicketActivityLog;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(private readonly ProjectService $projects) {}

    public function index(Request $request): View
    {
        /** @var User $actor */
        $actor = $request->user();

        $archived = $request->boolean('archived');

        $projects = Project::query()
            ->visibleTo($actor)
            ->when($archived, fn ($query) => $query->where('status', ProjectStatus::Archived), fn ($query) => $query->active())
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = '%'.trim((string) $request->input('search')).'%';
                $query->where(fn ($query) => $query->where('name', 'like', $search)->orWhere('key', 'like', $search));
            })
            ->with('owner')
            ->withCount([
                'tickets',
                'members',
                'tickets as closed_tickets_count' => fn ($query) => $query->where('status', 'closed'),
            ])
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('projects.index', compact('projects', 'archived'));
    }

    public function create(Request $request): View
    {
        $actor = $request->user();
        abort_unless($actor->can('create', Project::class), 403);

        return view('projects.create', [
            'users' => User::query()->active()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('create', Project::class), 403);

        $project = $this->projects->create($actor, $request->validated());

        return redirect()->route('projects.show', $project)
            ->with('success', "Project {$project->name} created.");
    }

    public function show(Request $request, Project $project): View
    {
        $actor = $request->user();
        abort_unless($actor->can('view', $project), 403);

        $project->load(['owner', 'creator', 'members']);

        $recentTickets = $project->tickets()
            ->with(['assignee', 'sprint'])
            ->whereNull('archived_at')
            ->latest('updated_at')
            ->limit(8)
            ->get();

        $activity = TicketActivityLog::query()
            ->whereHas('ticket', fn ($query) => $query->where('project_id', $project->id))
            ->with(['actor', 'ticket'])
            ->latest('created_at')
            ->limit(12)
            ->get();

        $sprints = $project->sprints()
            ->active()
            ->withCount(['tickets as tickets_count', 'tickets as closed_count' => fn ($query) => $query->where('status', 'closed')])
            ->orderBy('position')
            ->get();

        return view('projects.show', [
            'project' => $project,
            'statusCounts' => $project->ticketStatusCounts(),
            'recentTickets' => $recentTickets,
            'activity' => $activity,
            'sprints' => $sprints,
            'can' => [
                'update' => $actor->can('update', $project),
                'manageMembers' => $actor->can('manageMembers', $project),
                'manageSprints' => $actor->can('manageSprints', $project),
                'createTicket' => $actor->can('createTicket', $project),
                'manageApiKeys' => $actor->can('manageApiKeys', $project),
            ],
        ]);
    }

    public function edit(Request $request, Project $project): View
    {
        $actor = $request->user();
        abort_unless($actor->can('update', $project), 403);

        return view('projects.edit', [
            'project' => $project,
            'users' => User::query()->active()->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('update', $project), 403);

        $this->projects->update($project, $request->validated());

        return redirect()->route('projects.show', $project)->with('success', 'Project updated.');
    }

    public function archive(Request $request, Project $project): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('archive', $project), 403);

        $this->projects->archive($project);

        return redirect()->route('projects.index')->with('success', 'Project archived.');
    }
}
