<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAttachmentRequest;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Services\AttachmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketAttachmentController extends Controller
{
    public function __construct(private readonly AttachmentService $attachments) {}

    public function store(StoreAttachmentRequest $request, Ticket $ticket): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('uploadAttachment', $ticket), 403);

        $this->attachments->store($ticket, $actor, $request->file('file'));

        return redirect()->route('tickets.show', $ticket)->with('success', 'Attachment uploaded.')->withFragment('attachments');
    }

    public function download(Request $request, TicketAttachment $attachment): StreamedResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('view', $attachment), 403);

        $disk = Storage::disk('local');

        abort_unless($disk->exists($attachment->path), 404);

        return $disk->download($attachment->path, $attachment->original_name, [
            'Content-Type' => $attachment->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Request $request, TicketAttachment $attachment): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('delete', $attachment), 403);

        $ticket = $attachment->ticket;
        $this->attachments->delete($actor, $attachment);

        return redirect()->route('tickets.show', $ticket)->with('success', 'Attachment deleted.')->withFragment('attachments');
    }
}
