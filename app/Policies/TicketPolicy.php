<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Ticket $ticket): bool
    {
        return $user->roleFor($ticket->project) !== null;
    }

    public function create(User $user, Ticket $ticket): bool
    {
        return $user->roleFor($ticket->project)?->canCreateTicket() ?? false;
    }

    public function update(User $user, Ticket $ticket): bool
    {
        return $user->roleFor($ticket->project)?->canEditTicket() ?? false;
    }

    public function delete(User $user, Ticket $ticket): bool
    {
        return $user->roleFor($ticket->project)?->canDeleteTicket() ?? false;
    }

    public function changeStatus(User $user, Ticket $ticket): bool
    {
        return $user->roleFor($ticket->project)?->canChangeStatus() ?? false;
    }

    public function comment(User $user, Ticket $ticket): bool
    {
        return $user->roleFor($ticket->project)?->canComment() ?? false;
    }

    public function moderateComments(User $user, Ticket $ticket): bool
    {
        return $user->roleFor($ticket->project)?->canModerateComments() ?? false;
    }

    public function uploadAttachment(User $user, Ticket $ticket): bool
    {
        return $user->roleFor($ticket->project)?->canUploadAttachments() ?? false;
    }

    public function manageRelations(User $user, Ticket $ticket): bool
    {
        return $user->roleFor($ticket->project)?->canEditTicket() ?? false;
    }

    public function manageSubTickets(User $user, Ticket $ticket): bool
    {
        return $user->roleFor($ticket->project)?->canCreateTicket() ?? false;
    }

    public function viewActivity(User $user, Ticket $ticket): bool
    {
        return $this->view($user, $ticket);
    }
}
