<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommentRequest;
use App\Http\Requests\UpdateCommentRequest;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Services\CommentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TicketCommentController extends Controller
{
    public function __construct(private readonly CommentService $comments) {}

    public function store(StoreCommentRequest $request, Ticket $ticket): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('comment', $ticket), 403);

        $parent = $request->filled('parent_id')
            ? TicketComment::query()->where('ticket_id', $ticket->id)->findOrFail($request->integer('parent_id'))
            : null;

        $this->comments->create(
            $actor,
            $ticket,
            $request->string('body')->toString(),
            $parent,
            $request->file('attachments', []),
        );

        return redirect()->route('tickets.show', $ticket)->with('success', 'Comment added.')->withFragment('discussion');
    }

    public function update(UpdateCommentRequest $request, TicketComment $comment): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('update', $comment), 403);

        $this->comments->update($actor, $comment, $request->string('body')->toString());

        return redirect()->route('tickets.show', $comment->ticket)->with('success', 'Comment updated.')->withFragment('discussion');
    }

    public function destroy(Request $request, TicketComment $comment): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('delete', $comment), 403);

        $ticket = $comment->ticket;
        $this->comments->delete($actor, $comment);

        return redirect()->route('tickets.show', $ticket)->with('success', 'Comment deleted.')->withFragment('discussion');
    }
}
