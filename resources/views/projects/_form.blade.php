@php
    $isEdit = isset($project) && $project !== null;
@endphp

<form method="POST" action="{{ $action }}" class="space-y-5">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="grid gap-4 md:grid-cols-3">
        <div class="md:col-span-2">
            <label class="label" for="name">Project name</label>
            <input id="name" name="name" type="text" value="{{ old('name', $project?->name) }}" required class="input" placeholder="Customer Management Platform">
            <x-field-error name="name" />
        </div>
        <div>
            <label class="label" for="key">Project key</label>
            <input id="key" name="key" type="text" value="{{ old('key', $project?->key) }}" required maxlength="12" class="input font-mono uppercase" placeholder="CRM">
            <p class="mt-1 text-[11px] text-slate-500">Letters and numbers, e.g. CRM. Used for ticket IDs like CRM-001.</p>
            <x-field-error name="key" />
        </div>
    </div>

    <div>
        <label class="label" for="description">Description</label>
        <textarea id="description" name="description" rows="4" class="input" placeholder="What is this project about?">{{ old('description', $project?->description) }}</textarea>
        <x-field-error name="description" />
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label class="label" for="start_date">Start date</label>
            <input id="start_date" name="start_date" type="date" value="{{ old('start_date', $project?->start_date?->toDateString()) }}" class="input">
            <x-field-error name="start_date" />
        </div>
        <div>
            <label class="label" for="target_date">Target completion</label>
            <input id="target_date" name="target_date" type="date" value="{{ old('target_date', $project?->target_date?->toDateString()) }}" class="input">
            <x-field-error name="target_date" />
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label class="label" for="status">Status</label>
            <select id="status" name="status" class="input">
                @foreach (\App\Enums\ProjectStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(old('status', $project?->status?->value ?? 'active') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <x-field-error name="status" />
        </div>
        <div>
            <label class="label" for="owner_id">Owner / manager</label>
            <select id="owner_id" name="owner_id" class="input">
                @foreach ($users as $user)
                    <option value="{{ $user->id }}" @selected((int) old('owner_id', $project?->owner_id ?? request()->user()->id) === $user->id)>
                        {{ $user->name }} — {{ $user->role->label() }}{{ $user->isDummy() ? ' (dummy)' : '' }}
                    </option>
                @endforeach
            </select>
            <x-field-error name="owner_id" />
        </div>
    </div>

    <div class="flex items-center justify-end gap-2 border-t border-slate-800 pt-4">
        <a href="{{ $isEdit ? route('projects.show', $project) : route('projects.index') }}" class="btn-secondary">Cancel</a>
        <button type="submit" class="btn-primary">{{ $isEdit ? 'Save changes' : 'Create project' }}</button>
    </div>
</form>
