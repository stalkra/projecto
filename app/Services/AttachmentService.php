<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketComment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AttachmentService
{
    public const MAX_KILOBYTES = 10240;

    public const ALLOWED_EXTENSIONS = 'jpg,jpeg,png,gif,webp,pdf,txt,md,csv,doc,docx,xls,xlsx,zip';

    public function __construct(private readonly ActivityLogger $activity) {}

    public function store(Ticket $ticket, User $actor, UploadedFile $file, ?TicketComment $comment = null): TicketAttachment
    {
        $originalName = Str::limit(basename($file->getClientOriginalName()), 200, '');
        $path = $file->store("attachments/{$ticket->project_id}/{$ticket->id}", 'local');

        $attachment = TicketAttachment::create([
            'ticket_id' => $ticket->id,
            'comment_id' => $comment?->id,
            'uploaded_by' => $actor->id,
            'original_name' => $originalName,
            'path' => $path,
            'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
            'size' => $file->getSize(),
        ]);

        $this->activity->log($ticket, $actor, 'attachment_uploaded', meta: [
            'attachment_id' => $attachment->id,
            'name' => $originalName,
            'comment_id' => $comment?->id,
        ]);

        return $attachment;
    }

    public function delete(User $actor, TicketAttachment $attachment, bool $log = true): void
    {
        Storage::disk('local')->delete($attachment->path);
        $attachment->delete();

        if ($log) {
            $this->activity->log($attachment->ticket, $actor, 'attachment_deleted', meta: [
                'name' => $attachment->original_name,
            ]);
        }
    }
}
