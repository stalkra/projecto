<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RelationType;
use App\Enums\TicketStatus;
use App\Http\Requests\Api\AssignTicketRequest;
use App\Http\Requests\Api\StoreRelationRequest;
use App\Http\Requests\Api\StoreSubTicketRequest;
use App\Http\Requests\Api\StoreTicketRequest;
use App\Http\Requests\ChangeTicketStatusRequest;
use App\Http\Requests\StoreAttachmentRequest;
use App\Http\Requests\StoreCommentRequest;
use App\Http\Requests\UpdateCommentRequest;
use App\Http\Requests\UpdateTicketRequest;
use App\Http\Resources\ActivityResource;
use App\Http\Resources\AttachmentResource;
use App\Http\Resources\CommentResource;
use App\Http\Resources\RelationResource;
use App\Http\Resources\TicketResource;
use App\Models\Project;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketComment;
use App\Models\TicketRelation;
use App\Models\User;
use App\Services\AttachmentService;
use App\Services\CommentService;
use App\Services\TicketQuery;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketController extends ApiController
{
    public function __construct(
        private readonly TicketService $tickets,
        private readonly TicketQuery $queries,
        private readonly CommentService $comments,
        private readonly AttachmentService $attachments,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $key = $this->apiKey($request);
        $projectIds = Project::query()->visibleTo($this->actor($request))->pluck('id');

        if ($key->project_id !== null) {
            $projectIds = $projectIds->intersect([$key->project_id])->values();
        }

        $query = Ticket::query()
            ->whereIn('project_id', $projectIds)
            ->with(['project', 'assignee', 'reporter', 'sprint', 'labels', 'parent']);

        if ($request->filled('project_id') && $projectIds->contains((int) $request->input('project_id'))) {
            $query->where('project_id', (int) $request->input('project_id'));
        }

        $this->queries->apply($query, $request->all());

        $tickets = $query->orderBy('number')->paginate(25)->withQueryString();

        return TicketResource::collection($tickets);
    }

    public function show(Request $request, Ticket $ticket): TicketResource
    {
        $this->ensureTicketAccess($request, $ticket);

        $ticket->load([
            'project', 'assignee', 'reporter', 'sprint', 'parent', 'children',
            'labels', 'relationsOut.relatedTicket', 'relationsIn.ticket',
        ])->loadCount(['comments', 'attachments']);

        return new TicketResource($ticket);
    }

    public function store(StoreTicketRequest $request): JsonResponse
    {
        $actor = $this->actor($request);
        $project = Project::query()->findOrFail($request->integer('project_id'));

        $this->ensureProjectAccess($request, $project);
        abort_unless($actor->can('createTicket', $project), 403, 'You cannot create tickets in this project.');

        $ticket = $this->tickets->create($actor, $project, $request->validated());

        $ticket->load(['project', 'assignee', 'reporter', 'sprint', 'labels', 'parent']);

        return (new TicketResource($ticket))->response()->setStatusCode(201);
    }

    public function update(UpdateTicketRequest $request, Ticket $ticket): TicketResource
    {
        $actor = $this->actor($request);

        $this->ensureTicketAccess($request, $ticket);
        abort_unless($actor->can('update', $ticket), 403, 'You cannot update this ticket.');

        $ticket = $this->tickets->update($actor, $ticket, $request->validated());
        $ticket->load(['project', 'assignee', 'reporter', 'sprint', 'parent', 'labels', 'relationsOut.relatedTicket', 'relationsIn.ticket']);

        return new TicketResource($ticket);
    }

    public function changeStatus(ChangeTicketStatusRequest $request, Ticket $ticket): TicketResource
    {
        $actor = $this->actor($request);

        $this->ensureTicketAccess($request, $ticket);
        abort_unless($actor->can('changeStatus', $ticket), 403, 'You cannot change this ticket status.');

        $ticket = $this->tickets->changeStatus($actor, $ticket, TicketStatus::from($request->string('status')->toString()));
        $ticket->load(['project', 'assignee', 'reporter', 'sprint', 'parent', 'labels']);

        return new TicketResource($ticket);
    }

    public function assign(AssignTicketRequest $request, Ticket $ticket): TicketResource
    {
        $actor = $this->actor($request);

        $this->ensureTicketAccess($request, $ticket);
        abort_unless($actor->can('update', $ticket), 403, 'You cannot assign this ticket.');

        $assignee = $request->filled('assignee_id')
            ? User::query()->findOrFail($request->integer('assignee_id'))
            : null;

        $ticket = $this->tickets->assign($actor, $ticket, $assignee);
        $ticket->load(['project', 'assignee', 'reporter', 'sprint', 'parent', 'labels']);

        return new TicketResource($ticket);
    }

    public function comments(Request $request, Ticket $ticket): AnonymousResourceCollection
    {
        $this->ensureTicketAccess($request, $ticket);

        $all = $ticket->comments()
            ->with(['user', 'attachments'])
            ->orderBy('created_at')
            ->get();

        $grouped = $all->groupBy(fn (TicketComment $comment): string => (string) ($comment->parent_id ?? 'root'));

        $attachReplies = function (TicketComment $comment) use (&$attachReplies, $grouped): void {
            $replies = $grouped->get((string) $comment->id, collect());
            $comment->setRelation('replies', $replies);
            $replies->each(fn (TicketComment $reply) => $attachReplies($reply));
        };

        $roots = $grouped->get('root', collect());
        $roots->each(fn (TicketComment $comment) => $attachReplies($comment));

        return CommentResource::collection($roots);
    }

    public function storeComment(StoreCommentRequest $request, Ticket $ticket): JsonResponse
    {
        $actor = $this->actor($request);

        $this->ensureTicketAccess($request, $ticket);
        abort_unless($actor->can('comment', $ticket), 403, 'You cannot comment on this ticket.');

        $parent = $request->filled('parent_id')
            ? TicketComment::query()->where('ticket_id', $ticket->id)->findOrFail($request->integer('parent_id'))
            : null;

        $comment = $this->comments->create(
            $actor,
            $ticket,
            $request->string('body')->toString(),
            $parent,
            $request->file('attachments', []),
        );

        return (new CommentResource($comment))->response()->setStatusCode(201);
    }

    public function storeSubTicket(StoreSubTicketRequest $request, Ticket $ticket): JsonResponse
    {
        $actor = $this->actor($request);

        $this->ensureTicketAccess($request, $ticket);
        abort_unless($actor->can('manageSubTickets', $ticket), 403, 'You cannot create sub-tickets.');

        $data = array_merge($request->validated(), [
            'project_id' => $ticket->project_id,
            'parent_id' => $ticket->id,
            'sprint_id' => $request->input('sprint_id', $ticket->sprint_id),
        ]);

        $subTicket = $this->tickets->create($actor, $ticket->project, $data);
        $subTicket->load(['project', 'assignee', 'reporter', 'sprint', 'labels', 'parent']);

        return (new TicketResource($subTicket))->response()->setStatusCode(201);
    }

    public function storeRelation(StoreRelationRequest $request, Ticket $ticket): JsonResponse
    {
        $actor = $this->actor($request);

        $this->ensureTicketAccess($request, $ticket);
        abort_unless($actor->can('manageRelations', $ticket), 403, 'You cannot manage relations for this ticket.');

        $related = $request->filled('related_ticket_id')
            ? Ticket::query()->where('project_id', $ticket->project_id)->findOrFail($request->integer('related_ticket_id'))
            : Ticket::query()->where('project_id', $ticket->project_id)->where('key', $request->string('related_ticket_key')->toString())->firstOrFail();

        $relation = $this->tickets->addRelation($actor, $ticket, $related, RelationType::from($request->string('type')->toString()));
        $relation->load(['ticket', 'relatedTicket']);

        return (new RelationResource($relation))->response()->setStatusCode(201);
    }

    public function destroyRelation(Request $request, Ticket $ticket, string $relation): Response
    {
        $this->ensureTicketAccess($request, $ticket);
        abort_unless($this->actor($request)->can('manageRelations', $ticket), 403, 'You cannot manage relations for this ticket.');

        $relation = TicketRelation::query()
            ->where('ticket_id', $ticket->id)
            ->findOrFail($relation);

        $this->tickets->removeRelation($this->actor($request), $relation);

        return response()->noContent();
    }

    public function attachments(Request $request, Ticket $ticket): AnonymousResourceCollection
    {
        $this->ensureTicketAccess($request, $ticket);

        $attachments = $ticket->attachments()
            ->with('uploader')
            ->orderByDesc('created_at')
            ->get();

        return AttachmentResource::collection($attachments);
    }

    public function attachment(Request $request, Ticket $ticket, TicketAttachment $attachment): AttachmentResource
    {
        $this->ensureTicketAccess($request, $ticket);
        abort_unless($attachment->ticket_id === $ticket->id, 404);

        $attachment->load('uploader');

        return new AttachmentResource($attachment);
    }

    public function downloadAttachment(Request $request, Ticket $ticket, TicketAttachment $attachment): StreamedResponse
    {
        $this->ensureTicketAccess($request, $ticket);
        abort_unless($attachment->ticket_id === $ticket->id, 404);
        abort_unless($this->actor($request)->can('view', $attachment), 403, 'You do not have access to this attachment.');

        $disk = Storage::disk(config('projecto.attachments.disk'));
        abort_unless($disk->exists($attachment->path), 404);

        return $disk->download($attachment->path, $attachment->original_name, [
            'Content-Type' => $attachment->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function storeAttachment(StoreAttachmentRequest $request, Ticket $ticket): JsonResponse
    {
        $actor = $this->actor($request);

        $this->ensureTicketAccess($request, $ticket);
        abort_unless($actor->can('uploadAttachment', $ticket), 403, 'You cannot upload attachments to this ticket.');

        $attachment = $this->attachments->store($ticket, $actor, $request->file('file'));
        $attachment->load('uploader');

        return (new AttachmentResource($attachment))->response()->setStatusCode(201);
    }

    public function updateComment(UpdateCommentRequest $request, TicketComment $comment): CommentResource
    {
        $actor = $this->actor($request);

        $this->ensureTicketAccess($request, $comment->ticket);
        abort_unless($actor->can('update', $comment), 403, 'You cannot edit this comment.');

        $comment = $this->comments->update($actor, $comment, $request->string('body')->toString());

        return new CommentResource($comment);
    }

    public function destroyComment(Request $request, TicketComment $comment): Response
    {
        $actor = $this->actor($request);

        $this->ensureTicketAccess($request, $comment->ticket);
        abort_unless($actor->can('delete', $comment), 403, 'You cannot delete this comment.');

        $this->comments->delete($actor, $comment);

        return response()->noContent();
    }

    public function activity(Request $request, Ticket $ticket): AnonymousResourceCollection
    {
        $this->ensureTicketAccess($request, $ticket);

        $activity = $ticket->activityLogs()->with('actor')->paginate(50)->withQueryString();

        return ActivityResource::collection($activity);
    }
}
