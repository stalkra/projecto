<?php

namespace App\Policies;

use App\Models\TicketComment;
use App\Models\User;

class TicketCommentPolicy
{
    public function update(User $user, TicketComment $comment): bool
    {
        if ($comment->user_id === $user->id) {
            return true;
        }

        return $user->roleFor($comment->ticket->project)?->canModerateComments() ?? false;
    }

    public function delete(User $user, TicketComment $comment): bool
    {
        return $this->update($user, $comment);
    }
}
