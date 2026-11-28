<?php

namespace App\Policies;

use App\Models\TicketAttachment;
use App\Models\User;

class TicketAttachmentPolicy
{
    public function view(User $user, TicketAttachment $attachment): bool
    {
        return $user->roleFor($attachment->ticket->project) !== null;
    }

    public function delete(User $user, TicketAttachment $attachment): bool
    {
        if ($attachment->uploaded_by === $user->id) {
            return true;
        }

        return $user->roleFor($attachment->ticket->project)?->canEditTicket() ?? false;
    }
}
