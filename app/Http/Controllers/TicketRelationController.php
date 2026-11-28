<?php

namespace App\Http\Controllers;

use App\Enums\RelationType;
use App\Http\Requests\StoreRelationRequest;
use App\Models\Ticket;
use App\Models\TicketRelation;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TicketRelationController extends Controller
{
    public function __construct(private readonly TicketService $tickets) {}

    public function store(StoreRelationRequest $request, Ticket $ticket): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('manageRelations', $ticket), 403);

        $related = Ticket::query()
            ->where('project_id', $ticket->project_id)
            ->findOrFail($request->integer('related_ticket_id'));

        $this->tickets->addRelation($actor, $ticket, $related, RelationType::from($request->string('type')->toString()));

        return redirect()->route('tickets.show', $ticket)->with('success', 'Relationship added.')->withFragment('relations');
    }

    public function destroy(Request $request, TicketRelation $relation): RedirectResponse
    {
        $actor = $request->user();
        $ticket = $relation->ticket;

        abort_unless($ticket !== null, 404);
        abort_unless($actor->can('manageRelations', $ticket), 403);

        $this->tickets->removeRelation($actor, $relation);

        return redirect()->route('tickets.show', $ticket)->with('success', 'Relationship removed.')->withFragment('relations');
    }
}
