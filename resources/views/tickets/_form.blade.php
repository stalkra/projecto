@php
    $isEdit = $ticket !== null;
    $selectedLabels = old('label_ids', $ticket?->labels->pluck('id')->all() ?? []);
    $criteria = old('acceptance_criteria', $ticket?->acceptance_criteria ?? []);
    if (count($criteria) === 0) {
        $criteria = [''];
    }
@endphp

<form method="POST" action="{{ $isEdit ? route('tickets.update', $ticket) : route('projects.tickets.store', $project) }}" class="space-y-5">
    @csrf
    @if ($isEdit)
        @method('PATCH')
    @endif

    <div class="card p-5">
        <div class="space-y-4">
            <div>
                <label class="label" for="title">Title</label>
                <input id="title" name="title" type="text" value="{{ old('title', $ticket?->title) }}" required class="input" placeholder="Short, actionable summary">
                <x-field-error name="title" />
            </div>

            <div>
                <label class="label" for="description">Description <span class="normal-case text-slate-600">(Markdown supported)</span></label>
                <textarea id="description" name="description" rows="8" class="input font-mono text-[13px]" placeholder="Context, scope, links, and notes…">{{ old('description', $ticket?->description) }}</textarea>
                <x-field-error name="description" />
            </div>
        </div>
    </div>

    <div class="card p-5">
        <h3 class="mb-4 text-sm font-semibold text-slate-200">Classification &amp; planning</h3>
        <div class="grid gap-4 md:grid-cols-3">
            <div>
                <label class="label" for="type">Type</label>
                <select id="type" name="type" class="input">
                    @foreach ($types as $type)
                        <option value="{{ $type->value }}" @selected(old('type', $ticket?->type?->value ?? 'task') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
                <x-field-error name="type" />
            </div>
            <div>
                <label class="label" for="priority">Priority</label>
                <select id="priority" name="priority" class="input">
                    @foreach ($priorities as $priority)
                        <option value="{{ $priority->value }}" @selected(old('priority', $ticket?->priority?->value ?? 'medium') === $priority->value)>{{ $priority->label() }}</option>
                    @endforeach
                </select>
                <x-field-error name="priority" />
            </div>
            <div>
                <label class="label" for="status">Status</label>
                <select id="status" name="status" class="input">
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(old('status', $ticket?->status?->value ?? 'todo') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
                <x-field-error name="status" />
            </div>

            <div>
                <label class="label" for="assignee_id">Assignee</label>
                <select id="assignee_id" name="assignee_id" class="input">
                    <option value="">Unassigned</option>
                    @foreach ($members as $member)
                        <option value="{{ $member->id }}" @selected((string) old('assignee_id', $ticket?->assignee_id ?? '') === (string) $member->id)>{{ $member->name }}</option>
                    @endforeach
                </select>
                <x-field-error name="assignee_id" />
            </div>
            <div>
                <label class="label" for="sprint_id">Sprint / batch</label>
                <select id="sprint_id" name="sprint_id" class="input">
                    <option value="">Backlog</option>
                    @foreach ($sprints as $sprint)
                        <option value="{{ $sprint->id }}" @selected((string) old('sprint_id', $ticket?->sprint_id ?? $defaultSprintId ?? '') === (string) $sprint->id)>{{ $sprint->name }}</option>
                    @endforeach
                </select>
                <x-field-error name="sprint_id" />
            </div>
            <div>
                <label class="label" for="parent_id">Parent ticket</label>
                <select id="parent_id" name="parent_id" class="input">
                    <option value="">None</option>
                    @foreach ($parents as $parent)
                        <option value="{{ $parent->id }}" @selected((string) old('parent_id', $ticket?->parent_id ?? $defaultParentId ?? '') === (string) $parent->id)>{{ $parent->key }} · {{ \Illuminate\Support\Str::limit($parent->title, 48) }}</option>
                    @endforeach
                </select>
                <x-field-error name="parent_id" />
            </div>
            <div>
                <label class="label" for="due_date">Due date</label>
                <input id="due_date" name="due_date" type="date" value="{{ old('due_date', $ticket?->due_date?->toDateString()) }}" class="input">
                <x-field-error name="due_date" />
            </div>
            <div>
                <label class="label" for="estimate">Estimated effort</label>
                <input id="estimate" name="estimate" type="number" step="0.25" min="0" max="9999" value="{{ old('estimate', $ticket?->estimate) }}" class="input" placeholder="e.g. 3.5">
                <x-field-error name="estimate" />
            </div>
            <div>
                <label class="label" for="new_labels">New labels</label>
                <input id="new_labels" name="new_labels" type="text" value="{{ old('new_labels') }}" class="input" placeholder="backend, security">
                <p class="mt-1 text-[11px] text-slate-500">Comma separated. Created automatically in this project.</p>
                <x-field-error name="new_labels" />
            </div>
        </div>

        @if ($labels->isNotEmpty())
            <div class="mt-4">
                <span class="label">Existing labels</span>
                <div class="flex flex-wrap gap-2">
                    @foreach ($labels as $label)
                        <label class="flex cursor-pointer items-center gap-1.5 rounded-full border border-slate-700 bg-slate-900 px-2.5 py-1 text-xs text-slate-300 hover:border-slate-600">
                            <input type="checkbox" name="label_ids[]" value="{{ $label->id }}" @checked(in_array($label->id, $selectedLabels)) class="rounded border-slate-600 bg-slate-950 text-indigo-500">
                            {{ $label->name }}
                        </label>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <div class="card p-5">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-semibold text-slate-200">Acceptance criteria</h3>
            <button type="button" class="btn-secondary btn-xs" data-acceptance-add>+ Add criterion</button>
        </div>
        <div class="mt-3 space-y-2" data-acceptance-list>
            @foreach ($criteria as $criterion)
                <div class="flex items-center gap-2">
                    <input type="text" name="acceptance_criteria[]" value="{{ $criterion }}" class="input" placeholder="Describe an acceptance criterion">
                    <button type="button" class="btn-ghost btn-xs" data-acceptance-remove aria-label="Remove criterion">✕</button>
                </div>
            @endforeach
        </div>
        <x-field-error name="acceptance_criteria" />
    </div>

    <details class="card p-5" @if ($ticket?->type?->value === 'bug' || old('actual_behavior')) open @endif>
        <summary class="cursor-pointer text-sm font-semibold text-slate-200">Bug details <span class="font-normal text-slate-500">(expected vs actual, reproduction)</span></summary>
        <div class="mt-4 space-y-4">
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="label" for="expected_behavior">Expected behavior</label>
                    <textarea id="expected_behavior" name="expected_behavior" rows="4" class="input">{{ old('expected_behavior', $ticket?->expected_behavior) }}</textarea>
                </div>
                <div>
                    <label class="label" for="actual_behavior">Actual behavior</label>
                    <textarea id="actual_behavior" name="actual_behavior" rows="4" class="input">{{ old('actual_behavior', $ticket?->actual_behavior) }}</textarea>
                </div>
            </div>
            <div>
                <label class="label" for="steps_to_reproduce">Steps to reproduce</label>
                <textarea id="steps_to_reproduce" name="steps_to_reproduce" rows="4" class="input font-mono text-[13px]">{{ old('steps_to_reproduce', $ticket?->steps_to_reproduce) }}</textarea>
            </div>
        </div>
    </details>

    <div class="card p-5">
        <label class="label" for="technical_notes">Technical notes</label>
        <textarea id="technical_notes" name="technical_notes" rows="5" class="input font-mono text-[13px]" placeholder="Implementation notes, constraints, migration considerations…">{{ old('technical_notes', $ticket?->technical_notes) }}</textarea>
        <x-field-error name="technical_notes" />
    </div>

    <div class="flex items-center justify-end gap-2">
        <a href="{{ $isEdit ? route('tickets.show', $ticket) : route('projects.tickets.index', $project) }}" class="btn-secondary">Cancel</a>
        <button type="submit" class="btn-primary">{{ $isEdit ? 'Save changes' : 'Create ticket' }}</button>
    </div>
</form>
