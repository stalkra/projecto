<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CommentService
{
    public const MAX_DEPTH = 5;

    public function __construct(
        private readonly ActivityLogger $activity,
        private readonly AttachmentService $attachments,
    ) {}

    /**
     * @param  array<int, UploadedFile>  $files
     */
    public function create(User $actor, Ticket $ticket, string $body, ?TicketComment $parent = null, array $files = []): TicketComment
    {
        if ($parent !== null && $parent->ticket_id !== $ticket->id) {
            throw ValidationException::withMessages([
                'parent_id' => 'The comment being replied to belongs to a different ticket.',
            ]);
        }

        if ($parent !== null && $parent->depth() >= self::MAX_DEPTH) {
            throw ValidationException::withMessages([
                'parent_id' => 'This discussion thread is too deep. Reply to a higher-level comment.',
            ]);
        }

        return DB::transaction(function () use ($actor, $ticket, $body, $parent, $files): TicketComment {
            $comment = TicketComment::create([
                'ticket_id' => $ticket->id,
                'user_id' => $actor->id,
                'parent_id' => $parent?->id,
                'body' => trim($body),
            ]);

            foreach ($files as $file) {
                $this->attachments->store($ticket, $actor, $file, $comment);
            }

            $this->activity->log($ticket, $actor, 'comment_added', meta: [
                'comment_id' => $comment->id,
                'parent_id' => $parent?->id,
                'excerpt' => mb_substr(trim($body), 0, 140),
            ]);

            return $comment->refresh()->load(['user', 'attachments']);
        });
    }

    public function update(User $actor, TicketComment $comment, string $body): TicketComment
    {
        $comment->update([
            'body' => trim($body),
            'edited_at' => now(),
        ]);

        $this->activity->log($comment->ticket, $actor, 'comment_edited', meta: [
            'comment_id' => $comment->id,
        ]);

        return $comment->refresh()->load(['user', 'attachments']);
    }

    public function delete(User $actor, TicketComment $comment): void
    {
        DB::transaction(function () use ($actor, $comment): void {
            foreach ($comment->attachments as $attachment) {
                $this->attachments->delete($actor, $attachment, log: false);
            }

            $comment->delete();

            $this->activity->log($comment->ticket, $actor, 'comment_deleted', meta: [
                'comment_id' => $comment->id,
            ]);
        });
    }

    public function canModify(User $actor, TicketComment $comment): bool
    {
        if ($comment->user_id === $actor->id) {
            return true;
        }

        $role = $actor->roleFor($comment->ticket->project);

        return $role?->canModerateComments() ?? false;
    }
}
