@extends('layouts.app', ['pageTitle' => $ticket->key.' · '.$ticket->title])

@php
    $actor = request()->user();
    $overdue = $ticket->due_date && ! $ticket->isClosed() && $ticket->due_date->isPast();
    $childProgress = $ticket->children->isNotEmpty() ? $ticket->childProgress() : 0;
@endphp

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
            <a href="{{ route('projects.show', $project) }}" class="hover:text-slate-300">{{ $project->name }}</a>
            <span>/</span>
            <a href="{{ route('projects.tickets.index', $project) }}" class="hover:text-slate-300">Tickets</a>
            <span>/</span>
            <span class="font-mono text-slate-400">{{ $ticket->key }}</span>
        </div>

        <div class="card p-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-md bg-slate-800 px-2 py-0.5 font-mono text-xs font-semibold text-slate-300">{{ $ticket->key }}</span>
                        <x-badge :color="$ticket->type->color()">{{ $ticket->type->icon() }} {{ $ticket->type->label() }}</x-badge>
                        <x-badge :color="$ticket->priority->color()">{{ $ticket->priority->label() }}</x-badge>
                        @if ($ticket->isArchived())
                            <x-badge color="slate">Archived</x-badge>
                        @endif
                        @if ($ticket->parent)
                            <a href="{{ route('tickets.show', $ticket->parent) }}" class="text-[11px] text-slate-500 hover:text-indigo-300">Sub-ticket of {{ $ticket->parent->key }}</a>
                        @endif
                    </div>

                    <h2 class="mt-2 text-2xl font-semibold tracking-tight text-slate-100">{{ $ticket->title }}</h2>

                    <div class="mt-3 flex flex-wrap items-center gap-4 text-[11px] text-slate-500">
                        <span class="flex items-center gap-1.5"><x-avatar :user="$ticket->reporter" size="xs" /> Reported by {{ $ticket->reporter?->name ?? 'Unknown' }}</span>
                        <span>Created {{ $ticket->created_at?->format('M j, Y · g:i A') }}</span>
                        <span>Updated {{ $ticket->updated_at?->diffForHumans() }}</span>
                        @if ($ticket->due_date)
                            <span class="{{ $overdue ? 'font-medium text-rose-400' : '' }}">Due {{ $ticket->due_date->format('M j, Y') }}{{ $overdue ? ' · overdue' : '' }}</span>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($can['changeStatus'])
                        <form method="POST" action="{{ route('tickets.status', $ticket) }}">
                            @csrf
                            @method('PATCH')
                            <select name="status" class="input input-sm w-40" data-auto-submit aria-label="Change status">
                                @foreach ($statuses as $status)
                                    <option value="{{ $status->value }}" @selected($ticket->status === $status)>{{ $status->label() }}</option>
                                @endforeach
                            </select>
                        </form>
                    @else
                        <x-badge :color="$ticket->status->color()">{{ $ticket->status->label() }}</x-badge>
                    @endif

                    @if ($can['update'])
                        <a href="{{ route('tickets.edit', $ticket) }}" class="btn-secondary">Edit</a>
                    @endif
                    @if ($can['createSubTicket'])
                        <a href="{{ route('projects.tickets.create', ['project' => $project, 'parent_id' => $ticket->id]) }}" class="btn-secondary">Add sub-ticket</a>
                    @endif
                    @if ($can['update'])
                        <form method="POST" action="{{ $ticket->isArchived() ? route('tickets.restore', $ticket) : route('tickets.archive', $ticket) }}" data-confirm="{{ $ticket->isArchived() ? 'Restore this ticket?' : 'Archive this ticket?' }}">
                            @csrf
                            <button type="submit" class="btn-ghost">{{ $ticket->isArchived() ? 'Restore' : 'Archive' }}</button>
                        </form>
                    @endif
                    @if ($can['delete'])
                        <form method="POST" action="{{ route('tickets.destroy', $ticket) }}" data-confirm="Delete this ticket permanently? This also hides its comments and attachments.">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-danger">Delete</button>
                        </form>
                    @endif
                </div>
            </div>

            @if ($ticket->children->isNotEmpty())
                <div class="mt-4 border-t border-slate-800 pt-3">
                    <div class="flex items-center justify-between text-[11px] text-slate-500">
                        <span>{{ $ticket->children->where('status', \App\Enums\TicketStatus::Closed)->count() }}/{{ $ticket->children->count() }} sub-tickets closed</span>
                        <span>{{ $childProgress }}%</span>
                    </div>
                    <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-800">
                        <div class="h-full rounded-full bg-indigo-500" style="width: {{ $childProgress }}%"></div>
                    </div>
                </div>
            @endif
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            <div class="xl:col-span-2" data-tabs>
                <div class="flex gap-5 overflow-x-auto border-b border-slate-800">
                    <button type="button" data-tab-target="details" class="tab">Details</button>
                    <button type="button" data-tab-target="sub-tickets" class="tab">Sub-tickets · {{ $ticket->children->count() }}</button>
                    <button type="button" data-tab-target="relations" class="tab">Related · {{ count($relations) }}</button>
                    <button type="button" data-tab-target="attachments" class="tab">Attachments · {{ $attachments->count() }}</button>
                    <button type="button" data-tab-target="discussion" class="tab">Discussion · {{ $comments->count() }}</button>
                    <button type="button" data-tab-target="activity" class="tab">Activity</button>
                </div>

                <div class="pt-4">
                    <section data-tab-panel="details" class="space-y-4">
                        <div class="card p-4">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Description</h3>
                            @if ($ticket->description)
                                <div class="prose-ticket mt-2">{!! \App\Support\Markdown::render($ticket->description) !!}</div>
                            @else
                                <p class="mt-2 text-sm text-slate-500">No description yet.</p>
                            @endif
                        </div>

                        <div class="card p-4">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Acceptance criteria</h3>
                            @if (empty($ticket->acceptance_criteria))
                                <p class="mt-2 text-sm text-slate-500">No acceptance criteria defined.</p>
                            @else
                                <ul class="mt-2 space-y-1.5">
                                    @foreach ($ticket->acceptance_criteria as $criterion)
                                        <li class="flex items-start gap-2 text-sm text-slate-300">
                                            <span class="mt-0.5 text-slate-600">☐</span>
                                            <span>{{ $criterion }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>

                        @if ($ticket->type === \App\Enums\TicketType::Bug)
                            <div class="card p-4">
                                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Bug details</h3>
                                <div class="mt-3 grid gap-3 md:grid-cols-2">
                                    <div>
                                        <p class="text-[11px] font-medium text-slate-400">Expected behavior</p>
                                        <div class="prose-ticket mt-1">{!! \App\Support\Markdown::render($ticket->expected_behavior) ?: '<span class="text-slate-500">Not provided.</span>' !!}</div>
                                    </div>
                                    <div>
                                        <p class="text-[11px] font-medium text-slate-400">Actual behavior</p>
                                        <div class="prose-ticket mt-1">{!! \App\Support\Markdown::render($ticket->actual_behavior) ?: '<span class="text-slate-500">Not provided.</span>' !!}</div>
                                    </div>
                                </div>
                                <div class="mt-3">
                                    <p class="text-[11px] font-medium text-slate-400">Steps to reproduce</p>
                                    <pre class="mt-1 overflow-x-auto rounded-lg bg-slate-950 p-3 text-xs text-slate-300">{{ $ticket->steps_to_reproduce ?: 'Not provided.' }}</pre>
                                </div>
                            </div>
                        @endif

                        @if ($ticket->technical_notes)
                            <div class="card p-4">
                                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Technical notes</h3>
                                <div class="prose-ticket mt-2">{!! \App\Support\Markdown::render($ticket->technical_notes) !!}</div>
                            </div>
                        @endif

                        @if (! empty($ticket->metadata))
                            <div class="card p-4">
                                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Metadata</h3>
                                <dl class="mt-2 grid gap-2 sm:grid-cols-2">
                                    @foreach ($ticket->metadata as $key => $value)
                                        <div class="rounded-md bg-slate-950/60 px-2 py-1.5">
                                            <dt class="text-[10px] uppercase tracking-wide text-slate-500">{{ $key }}</dt>
                                            <dd class="text-xs text-slate-300">{{ is_array($value) ? json_encode($value) : $value }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            </div>
                        @endif
                    </section>

                    <section data-tab-panel="sub-tickets" class="hidden space-y-3">
                        @if ($ticket->parent)
                            <div class="card p-3">
                                <p class="text-[11px] uppercase tracking-wide text-slate-500">Parent ticket</p>
                                <a href="{{ route('tickets.show', $ticket->parent) }}" class="mt-1 flex items-center gap-2 text-sm text-slate-200 hover:text-indigo-300">
                                    <span class="font-mono text-xs text-slate-500">{{ $ticket->parent->key }}</span>
                                    {{ $ticket->parent->title }}
                                </a>
                            </div>
                        @endif

                        <div class="card overflow-hidden">
                            <div class="flex items-center justify-between border-b border-slate-800 px-4 py-3">
                                <h3 class="text-sm font-semibold text-slate-200">Sub-tickets</h3>
                                @if ($can['createSubTicket'])
                                    <a href="{{ route('projects.tickets.create', ['project' => $project, 'parent_id' => $ticket->id]) }}" class="btn-secondary btn-xs">Add</a>
                                @endif
                            </div>
                            @if ($ticket->children->isEmpty())
                                <p class="px-4 py-6 text-center text-xs text-slate-500">No sub-tickets. Break this work into independently assignable pieces.</p>
                            @else
                                <div class="divide-y divide-slate-800">
                                    @foreach ($ticket->children as $child)
                                        <a href="{{ route('tickets.show', $child) }}" class="flex items-center gap-3 px-4 py-3 hover:bg-slate-900/60">
                                            <span class="w-16 shrink-0 font-mono text-[11px] text-slate-500">{{ $child->key }}</span>
                                            <span class="min-w-0 flex-1 truncate text-sm text-slate-200">{{ $child->title }}</span>
                                            <x-badge :color="$child->priority->color()">{{ $child->priority->label() }}</x-badge>
                                            <x-badge :color="$child->status->color()">{{ $child->status->label() }}</x-badge>
                                            <x-avatar :user="$child->assignee" size="xs" />
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </section>

                    <section data-tab-panel="relations" class="hidden space-y-3">
                        <div class="card p-4">
                            <h3 class="text-sm font-semibold text-slate-200">Related tickets</h3>
                            @if (empty($relations))
                                <p class="mt-2 text-xs text-slate-500">No relationships yet.</p>
                            @else
                                <div class="mt-3 divide-y divide-slate-800">
                                    @foreach ($relations as $row)
                                        <div class="flex items-center gap-3 py-2">
                                            <span class="w-32 shrink-0 text-[11px] text-slate-500">{{ $row['type'] }}</span>
                                            <a href="{{ route('tickets.show', $row['ticket']) }}" class="min-w-0 flex-1 truncate text-sm text-slate-200 hover:text-indigo-300">
                                                <span class="font-mono text-[11px] text-slate-500">{{ $row['ticket']->key }}</span>
                                                {{ $row['ticket']->title }}
                                            </a>
                                            <x-badge :color="$row['ticket']->status->color()">{{ $row['ticket']->status->label() }}</x-badge>
                                            @if ($can['manageRelations'])
                                                <form method="POST" action="{{ route('tickets.relations.destroy', $row['relation']) }}" data-confirm="Remove this relationship?">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn-ghost btn-xs text-rose-400">Remove</button>
                                                </form>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        @if ($can['manageRelations'] && $relatedCandidates->isNotEmpty())
                            <form method="POST" action="{{ route('tickets.relations.store', $ticket) }}" class="card flex flex-wrap items-end gap-2 p-4">
                                @csrf
                                <div class="min-w-[200px] flex-1">
                                    <label class="label" for="related_ticket_id">Ticket</label>
                                    <select id="related_ticket_id" name="related_ticket_id" class="input input-sm" required>
                                        @foreach ($relatedCandidates as $candidate)
                                            <option value="{{ $candidate->id }}">{{ $candidate->key }} · {{ \Illuminate\Support\Str::limit($candidate->title, 60) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="w-44">
                                    <label class="label" for="type">Relationship</label>
                                    <select id="type" name="type" class="input input-sm" required>
                                        @foreach ($relationTypes as $type)
                                            <option value="{{ $type['value'] }}">{{ $type['label'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="submit" class="btn-secondary">Add relation</button>
                            </form>
                        @endif
                    </section>

                    <section data-tab-panel="attachments" class="hidden space-y-3">
                        @if ($can['upload'])
                            <form method="POST" action="{{ route('tickets.attachments.store', $ticket) }}" enctype="multipart/form-data" class="card flex flex-wrap items-center gap-2 p-4">
                                @csrf
                                <input type="file" name="file" required class="flex-1 text-xs text-slate-400 file:mr-3 file:rounded-md file:border-0 file:bg-slate-800 file:px-3 file:py-1.5 file:text-xs file:text-slate-300">
                                <button type="submit" class="btn-secondary">Upload</button>
                                <p class="w-full text-[10px] text-slate-600">Images, PDF, text, Markdown, CSV, Office documents or ZIP. Max 10 MB.</p>
                            </form>
                        @endif

                        <div class="card overflow-hidden">
                            @if ($attachments->isEmpty())
                                <p class="px-4 py-6 text-center text-xs text-slate-500">No attachments.</p>
                            @else
                                <div class="divide-y divide-slate-800">
                                    @foreach ($attachments as $attachment)
                                        <div class="flex items-center gap-3 px-4 py-3">
                                            <span class="text-lg text-slate-600">{{ $attachment->isImage() ? '▧' : '▤' }}</span>
                                            <div class="min-w-0 flex-1">
                                                <a href="{{ route('attachments.download', $attachment) }}" class="block truncate text-sm text-slate-200 hover:text-indigo-300">{{ $attachment->original_name }}</a>
                                                <p class="text-[10px] text-slate-500">{{ $attachment->humanSize() }} · {{ $attachment->uploader?->name ?? 'Unknown' }} · {{ $attachment->created_at?->diffForHumans() }}</p>
                                            </div>
                                            @if ($actor->can('delete', $attachment))
                                                <form method="POST" action="{{ route('attachments.destroy', $attachment) }}" data-confirm="Delete this attachment?">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn-ghost btn-xs text-rose-400">Delete</button>
                                                </form>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </section>

                    <section data-tab-panel="discussion" class="hidden space-y-4">
                        @if ($can['comment'])
                            <form method="POST" action="{{ route('tickets.comments.store', $ticket) }}" enctype="multipart/form-data" class="card p-4">
                                @csrf
                                <label class="label" for="body">Add to the discussion</label>
                                <textarea id="body" name="body" rows="4" required class="input" placeholder="Ask a question, share findings, or reply to the team… (Markdown supported)"></textarea>
                                <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                                    <input type="file" name="attachments[]" multiple class="text-[11px] text-slate-400 file:mr-2 file:rounded-md file:border-0 file:bg-slate-800 file:px-2 file:py-1 file:text-[11px] file:text-slate-300">
                                    <button type="submit" class="btn-primary">Comment</button>
                                </div>
                            </form>
                        @endif

                        @if ($comments->isEmpty())
                            <x-empty title="No discussion yet" message="Start the conversation with the project team." />
                        @else
                            <div class="space-y-3">
                                @foreach ($commentsByParent['root'] ?? collect() as $comment)
                                    @include('tickets.partials.comment', ['comment' => $comment, 'depth' => 0])
                                @endforeach
                            </div>
                        @endif
                    </section>

                    <section data-tab-panel="activity" class="hidden">
                        <div class="card p-4">
                            @if ($activity->isEmpty())
                                <p class="text-center text-xs text-slate-500">No activity recorded.</p>
                            @else
                                <ol class="relative space-y-4 border-l border-slate-800 pl-4">
                                    @foreach ($activity as $log)
                                        <li class="relative">
                                            <span class="absolute -left-[21px] top-1.5 h-2 w-2 rounded-full bg-slate-600 ring-2 ring-slate-950"></span>
                                            <div class="flex items-start gap-2">
                                                <x-avatar :user="$log->actor" size="xs" />
                                                <div class="min-w-0">
                                                    <p class="text-xs text-slate-300">
                                                        <span class="font-medium text-slate-200">{{ $log->actor?->name ?? 'System' }}</span>
                                                        {{ $log->label() }}
                                                    </p>
                                                    @if ($log->field && ($log->old_value !== null || $log->new_value !== null))
                                                        <p class="mt-0.5 text-[11px] text-slate-500">
                                                            <span class="text-slate-600">{{ $log->field }}:</span>
                                                            <span class="text-slate-500">{{ \App\Support\ActivityFormatter::value($log, $log->old_value) }}</span>
                                                            <span class="text-slate-600">→</span>
                                                            <span class="text-slate-300">{{ \App\Support\ActivityFormatter::value($log, $log->new_value) }}</span>
                                                        </p>
                                                    @endif
                                                    @if (! empty($log->meta['related_key']))
                                                        <p class="mt-0.5 text-[11px] text-slate-500">Related: <span class="font-mono text-slate-400">{{ $log->meta['related_key'] }}</span></p>
                                                    @endif
                                                    <p class="mt-0.5 text-[10px] text-slate-600">{{ $log->created_at?->format('M j, Y · g:i A') }}</p>
                                                </div>
                                            </div>
                                        </li>
                                    @endforeach
                                </ol>
                            @endif
                        </div>
                    </section>
                </div>
            </div>

            <aside class="space-y-4">
                <div class="card p-4">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Details</h3>
                    <dl class="mt-3 space-y-3 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-slate-500">Status</dt>
                            <dd><x-badge :color="$ticket->status->color()">{{ $ticket->status->label() }}</x-badge></dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-slate-500">Assignee</dt>
                            <dd class="flex items-center gap-1.5 text-slate-300"><x-avatar :user="$ticket->assignee" size="xs" /> {{ $ticket->assignee?->name ?? 'Unassigned' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-slate-500">Reporter</dt>
                            <dd class="flex items-center gap-1.5 text-slate-300"><x-avatar :user="$ticket->reporter" size="xs" /> {{ $ticket->reporter?->name ?? 'Unknown' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-slate-500">Sprint</dt>
                            <dd class="text-slate-300">{{ $ticket->sprint?->name ?? 'Backlog' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-slate-500">Parent</dt>
                            <dd>
                                @if ($ticket->parent)
                                    <a href="{{ route('tickets.show', $ticket->parent) }}" class="font-mono text-indigo-300 hover:text-indigo-200">{{ $ticket->parent->key }}</a>
                                @else
                                    <span class="text-slate-500">None</span>
                                @endif
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-slate-500">Due date</dt>
                            <dd class="{{ $overdue ? 'font-medium text-rose-400' : 'text-slate-300' }}">{{ $ticket->due_date?->format('M j, Y') ?? 'None' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-slate-500">Estimate</dt>
                            <dd class="text-slate-300">{{ $ticket->estimate !== null ? $ticket->estimate.' pts' : '—' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-slate-500">Created</dt>
                            <dd class="text-slate-300">{{ $ticket->created_at?->format('M j, Y') }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-slate-500">Updated</dt>
                            <dd class="text-slate-300">{{ $ticket->updated_at?->diffForHumans() }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="card p-4">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Labels</h3>
                    @if ($ticket->labels->isEmpty())
                        <p class="mt-2 text-xs text-slate-500">No labels.</p>
                    @else
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($ticket->labels as $label)
                                <span class="rounded-full bg-slate-800 px-2 py-0.5 text-[11px] text-slate-300">{{ $label->name }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="card p-4">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Shortcuts</h3>
                    <div class="mt-2 space-y-1">
                        <a href="{{ route('projects.board', ['project' => $project, 'sprint' => $ticket->sprint_id]) }}" class="block rounded-md px-2 py-1.5 text-xs text-slate-400 hover:bg-slate-800 hover:text-slate-200">Open on Kanban board</a>
                        <a href="{{ route('projects.backlog', $project) }}" class="block rounded-md px-2 py-1.5 text-xs text-slate-400 hover:bg-slate-800 hover:text-slate-200">Project backlog</a>
                        @if ($ticket->sprint)
                            <a href="{{ route('projects.sprints.show', [$project, $ticket->sprint]) }}" class="block rounded-md px-2 py-1.5 text-xs text-slate-400 hover:bg-slate-800 hover:text-slate-200">Sprint task list</a>
                        @endif
                    </div>
                </div>
            </aside>
        </div>
    </div>
@endsection
