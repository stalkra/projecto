<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\ProjectMemberResource;
use App\Http\Resources\ProjectResource;
use App\Http\Resources\SprintResource;
use App\Http\Resources\TicketResource;
use App\Models\Project;
use App\Models\Sprint;
use App\Services\TicketQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProjectController extends ApiController
{
    public function __construct(private readonly TicketQuery $tickets) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $key = $this->apiKey($request);

        $projects = Project::query()
            ->visibleTo($this->actor($request))
            ->when($key->project_id !== null, fn ($query) => $query->whereKey($key->project_id))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = '%'.trim((string) $request->input('search')).'%';
                $query->where(fn ($query) => $query->where('name', 'like', $search)->orWhere('key', 'like', $search));
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->with(['owner'])
            ->withCount([
                'tickets' => fn ($query) => $query->whereNull('archived_at'),
                'members',
                'openTickets',
            ])
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return ProjectResource::collection($projects);
    }

    public function show(Request $request, Project $project): ProjectResource
    {
        $this->ensureProjectAccess($request, $project);

        $project->load(['owner', 'creator', 'members'])->loadCount([
            'tickets' => fn ($query) => $query->whereNull('archived_at'),
            'members',
            'openTickets',
        ]);

        return new ProjectResource($project);
    }

    public function members(Request $request, Project $project): AnonymousResourceCollection
    {
        $this->ensureProjectAccess($request, $project);

        $members = $project->projectMembers()
            ->with('user')
            ->orderBy('id')
            ->get();

        return ProjectMemberResource::collection($members);
    }

    public function sprints(Request $request, Project $project): AnonymousResourceCollection
    {
        $this->ensureProjectAccess($request, $project);

        $sprints = $project->sprints()
            ->when(! $request->boolean('include_archived'), fn ($query) => $query->whereNull('archived_at'))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->withCount([
                'tickets as tickets_count' => fn ($query) => $query->whereNull('archived_at'),
                'tickets as closed_count' => fn ($query) => $query->where('status', 'closed'),
            ])
            ->orderBy('position')
            ->get();

        return SprintResource::collection($sprints);
    }

    public function sprint(Request $request, Project $project, Sprint $sprint): SprintResource
    {
        $this->ensureProjectAccess($request, $project);
        abort_unless($sprint->project_id === $project->id, 404);

        $sprint->loadCount([
            'tickets as tickets_count' => fn ($query) => $query->whereNull('archived_at'),
            'tickets as closed_count' => fn ($query) => $query->where('status', 'closed'),
        ]);

        return new SprintResource($sprint);
    }

    public function sprintTickets(Request $request, Project $project, Sprint $sprint): AnonymousResourceCollection
    {
        $this->ensureProjectAccess($request, $project);
        abort_unless($sprint->project_id === $project->id, 404);

        $query = $sprint->tickets()->with(['assignee', 'reporter', 'sprint', 'labels', 'parent']);
        $this->tickets->apply($query, $request->all());

        $tickets = $query->orderBy('number')->paginate(25)->withQueryString();

        return TicketResource::collection($tickets);
    }

    public function tickets(Request $request, Project $project): AnonymousResourceCollection
    {
        $this->ensureProjectAccess($request, $project);

        $query = $project->tickets()->with(['assignee', 'reporter', 'sprint', 'labels', 'parent']);
        $this->tickets->apply($query, $request->all());

        $tickets = $query->orderBy('number')->paginate(25)->withQueryString();

        return TicketResource::collection($tickets);
    }
}
