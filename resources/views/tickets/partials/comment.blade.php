@php
    $actor = request()->user();
    $canEditComment = $actor->can('update', $comment);
    $canDeleteComment = $actor->can('delete', $comment);
    $replies = $commentsByParent[(string) $comment->id] ?? collect();
    $indent = min($depth, 4) * 20;
@endphp

<div id="comment-{{ $comment->id }}" class="rounded-lg border border-slate-800 bg-slate-900/50 p-3" style="margin-left: {{ $indent }}px">
    <div class="flex items-start justify-between gap-3">
        <div class="flex items-center gap-2">
            <x-avatar :user="$comment->user" size="sm" />
            <div>
                <p class="text-xs font-medium text-slate-200">
                    {{ $comment->user?->name ?? 'Deleted user' }}
                    @if ($comment->user)
                        <span class="font-normal text-slate-500">· {{ $comment->user->role->label() }}</span>
                    @endif
                </p>
                <p class="text-[10px] text-slate-500">
                    {{ $comment->created_at?->format('M j, Y · g:i A') }}
                    @if ($comment->isEdited())
                        <span class="text-slate-600">· edited {{ $comment->edited_at?->diffForHumans() }}</span>
                    @endif
                </p>
            </div>
        </div>

        <div class="flex items-center gap-1">
            @if ($can['comment'] && $depth < 5)
                <button type="button" class="btn-ghost btn-xs" data-reply-toggle="{{ $comment->id }}">Reply</button>
            @endif
            @if ($canEditComment)
                <details class="relative">
                    <summary class="btn-ghost btn-xs cursor-pointer list-none">Edit</summary>
                    <div class="absolute right-0 z-10 mt-1 w-72 rounded-lg border border-slate-700 bg-slate-900 p-3 shadow-xl">
                        <form method="POST" action="{{ route('comments.update', $comment) }}" class="space-y-2">
                            @csrf
                            @method('PATCH')
                            <textarea name="body" rows="4" required class="input text-xs">{{ $comment->body }}</textarea>
                            <button type="submit" class="btn-primary btn-xs w-full">Save comment</button>
                        </form>
                    </div>
                </details>
            @endif
            @if ($canDeleteComment)
                <form method="POST" action="{{ route('comments.destroy', $comment) }}" data-confirm="Delete this comment and its replies?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-ghost btn-xs text-rose-400 hover:text-rose-300">Delete</button>
                </form>
            @endif
        </div>
    </div>

    <div class="prose-ticket mt-2">{!! \App\Support\Markdown::render($comment->body) !!}</div>

    @if ($comment->attachments->isNotEmpty())
        <div class="mt-2 flex flex-wrap gap-2">
            @foreach ($comment->attachments as $attachment)
                <a href="{{ route('attachments.download', $attachment) }}" class="inline-flex items-center gap-1 rounded-md border border-slate-700 bg-slate-950 px-2 py-1 text-[11px] text-slate-300 hover:border-slate-600">
                    <span>{{ $attachment->isImage() ? '▧' : '▤' }}</span>
                    {{ $attachment->original_name }}
                    <span class="text-slate-600">{{ $attachment->humanSize() }}</span>
                </a>
            @endforeach
        </div>
    @endif

    @if ($can['comment'])
        <form id="reply-form-{{ $comment->id }}" method="POST" action="{{ route('tickets.comments.store', $ticket) }}" enctype="multipart/form-data" class="mt-3 hidden space-y-2">
            @csrf
            <input type="hidden" name="parent_id" value="{{ $comment->id }}">
            <textarea name="body" rows="3" required class="input text-xs" placeholder="Reply in this thread… (Markdown supported)"></textarea>
            <div class="flex items-center justify-between gap-2">
                <input type="file" name="attachments[]" multiple class="text-[11px] text-slate-400 file:mr-2 file:rounded-md file:border-0 file:bg-slate-800 file:px-2 file:py-1 file:text-[11px] file:text-slate-300">
                <button type="submit" class="btn-primary btn-xs">Reply</button>
            </div>
        </form>
    @endif

    @if ($replies->isNotEmpty())
        <div class="mt-3 space-y-2 border-l border-slate-800 pl-2">
            @foreach ($replies as $reply)
                @include('tickets.partials.comment', ['comment' => $reply, 'depth' => $depth + 1])
            @endforeach
        </div>
    @endif
</div>
