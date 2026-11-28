<?php

namespace App\Http\Controllers;

use App\Enums\RelationType;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\TicketType;
use App\Http\Requests\ChangeTicketStatusRequest;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\UpdateTicketRequest;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketQuery;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function __construct(
        private readonly TicketService $tickets,
        private readonly TicketQuery $queries,
    ) {}

    public function index(Request $request, Project $project): View
    {
        $actor = $request->user();
        abort_unless($actor->can('view', $project), 403);

        $query = $project->tickets()->with(['assignee', 'labels', 'sprint', 'parent']);
        $this->queries->apply($query, $request->all());

        $tickets = $query->orderByDesc('updated_at')->paginate(20)->withQueryString();

        return view('tickets.index', [
            'project' => $project,
            'tickets' => $tickets,
            'filters' => $request->only(['search', 'status', 'type', 'priority', 'assignee', 'sprint', 'archived']),
            'members' => $project->members()->orderBy('name')->get(),
            'sprints' => $project->sprints()->orderBy('position')->get(),
            'labels' => $project->labels()->orderBy('name')->get(),
            'statuses' => TicketStatus::cases(),
            'priorities' => TicketPriority::cases(),
            'types' => TicketType::cases(),
            'canCreate' => $actor->can('createTicket', $project),
        ]);
    }

    public function indexGlobal(Request $request): View
    {
        /** @var User $actor */
        $actor = $request->user();

        $projects = Project::query()->visibleTo($actor)->orderBy('name')->get();
        $projectIds = $projects->pluck('id');

        $query = Ticket::query()
            ->whereIn('project_id', $projectIds)
            ->with(['project', 'assignee', 'labels', 'sprint']);

        if ($request->filled('project') && $projectIds->contains((int) $request->input('project'))) {
            $query->where('project_id', (int) $request->input('project'));
        }

        $this->queries->apply($query, $request->all());

        $tickets = $query->orderByDesc('updated_at')->paginate(25)->withQueryString();

        return view('tickets.all', [
            'tickets' => $tickets,
            'projects' => $projects,
            'filters' => $request->only(['search', 'status', 'type', 'priority', 'assignee', 'project', 'archived']),
            'statuses' => TicketStatus::cases(),
            'priorities' => TicketPriority::cases(),
            'types' => TicketType::cases(),
        ]);
    }

    public function create(Request $request, Project $project): View
    {
        $actor = $request->user();
        abort_unless($actor->can('createTicket', $project), 403);

        return view('tickets.create', $this->formData($project) + [
            'ticket' => null,
            'defaultParentId' => $request->integer('parent_id') ?: null,
            'defaultSprintId' => $request->integer('sprint_id') ?: null,
        ]);
    }

    public function store(StoreTicketRequest $request, Project $project): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('createTicket', $project), 403);

        $ticket = $this->tickets->create($actor, $project, $this->withNewLabels($request->validated()));

        return redirect()->route('tickets.show', $ticket)
            ->with('success', "{$ticket->key} created.");
    }

    public function show(Request $request, Ticket $ticket): View
    {
        $actor = $request->user();
        abort_unless($actor->can('view', $ticket), 403);

        $ticket->load([
            'project', 'assignee', 'reporter', 'sprint', 'parent', 'labels',
            'children.assignee', 'children.labels',
        ]);

        $comments = $ticket->comments()->with(['user', 'attachments'])->orderBy('created_at')->get();
        $commentsByParent = $comments->groupBy(fn ($comment): string => (string) ($comment->parent_id ?? 'root'));

        $relations = $ticket->allRelations();
        $relatedIds = collect($relations)->pluck('ticket.id')->push($ticket->id)->unique()->all();

        $relatedCandidates = Ticket::query()
            ->where('project_id', $ticket->project_id)
            ->whereNotIn('id', $relatedIds)
            ->orderBy('key')
            ->limit(200)
            ->get(['id', 'key', 'title']);

        return view('tickets.show', [
            'ticket' => $ticket,
            'project' => $ticket->project,
            'comments' => $comments,
            'commentsByParent' => $commentsByParent,
            'attachments' => $ticket->attachments()->whereNull('comment_id')->with('uploader')->latest()->get(),
            'activity' => $ticket->activityLogs()->with('actor')->limit(100)->get(),
            'relations' => $relations,
            'relatedCandidates' => $relatedCandidates,
            'statuses' => TicketStatus::cases(),
            'relationTypes' => RelationType::options(),
            'can' => [
                'update' => $actor->can('update', $ticket),
                'delete' => $actor->can('delete', $ticket),
                'comment' => $actor->can('comment', $ticket),
                'changeStatus' => $actor->can('changeStatus', $ticket),
                'manageRelations' => $actor->can('manageRelations', $ticket),
                'upload' => $actor->can('uploadAttachment', $ticket),
                'moderate' => $actor->can('moderateComments', $ticket),
                'createSubTicket' => $actor->can('manageSubTickets', $ticket),
            ],
        ]);
    }

    public function edit(Request $request, Ticket $ticket): View
    {
        $actor = $request->user();
        abort_unless($actor->can('update', $ticket), 403);

        return view('tickets.edit', $this->formData($ticket->project, $ticket) + [
            'ticket' => $ticket,
        ]);
    }

    public function update(UpdateTicketRequest $request, Ticket $ticket): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('update', $ticket), 403);

        $this->tickets->update($actor, $ticket, $this->withNewLabels($request->validated()));

        return redirect()->route('tickets.show', $ticket)->with('success', 'Ticket updated.');
    }

    public function destroy(Request $request, Ticket $ticket): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('delete', $ticket), 403);

        $project = $ticket->project;
        $this->tickets->delete($actor, $ticket);

        return redirect()->route('projects.tickets.index', $project)->with('success', 'Ticket deleted.');
    }

    public function archive(Request $request, Ticket $ticket): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('update', $ticket), 403);

        $this->tickets->archive($actor, $ticket);

        return back()->with('success', 'Ticket archived.');
    }

    public function restore(Request $request, Ticket $ticket): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('update', $ticket), 403);

        $this->tickets->restore($actor, $ticket);

        return back()->with('success', 'Ticket restored.');
    }

    public function changeStatus(ChangeTicketStatusRequest $request, Ticket $ticket): JsonResponse|RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('changeStatus', $ticket), 403);

        $ticket = $this->tickets->changeStatus($actor, $ticket, TicketStatus::from($request->string('status')->toString()));

        if ($request->expectsJson()) {
            return response()->json([
                'data' => [
                    'key' => $ticket->key,
                    'status' => $ticket->status->value,
                    'status_label' => $ticket->status->label(),
                ],
            ]);
        }

        return back()->with('success', "{$ticket->key} moved to {$ticket->status->label()}.");
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withNewLabels(array $data): array
    {
        if (filled($data['new_labels'] ?? null)) {
            $names = array_filter(array_map('trim', explode(',', (string) $data['new_labels'])));
            $data['labels'] = array_values(array_unique(array_merge($data['labels'] ?? [], $names)));
        }

        unset($data['new_labels']);

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Project $project, ?Ticket $ticket = null): array
    {
        $excludeIds = $ticket === null ? [] : [$ticket->id, ...$ticket->children()->pluck('id')->all()];

        return [
            'project' => $project,
            'members' => $project->members()->orderBy('name')->get(),
            'sprints' => $project->sprints()->active()->orderBy('position')->get(),
            'labels' => $project->labels()->orderBy('name')->get(),
            'parents' => $project->tickets()
                ->whereNull('archived_at')
                ->when($excludeIds !== [], fn ($query) => $query->whereNotIn('id', $excludeIds))
                ->orderBy('key')
                ->limit(300)
                ->get(['id', 'key', 'title']),
            'statuses' => TicketStatus::cases(),
            'priorities' => TicketPriority::cases(),
            'types' => TicketType::cases(),
        ];
    }
}
