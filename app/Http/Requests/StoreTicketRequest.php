<?php

namespace App\Http\Requests;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\TicketType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:50000'],
            'type' => ['nullable', Rule::enum(TicketType::class)],
            'priority' => ['nullable', Rule::enum(TicketPriority::class)],
            'status' => ['nullable', Rule::enum(TicketStatus::class)],
            'assignee_id' => ['nullable', 'integer', 'exists:users,id'],
            'sprint_id' => ['nullable', 'integer', 'exists:sprints,id'],
            'parent_id' => ['nullable', 'integer', 'exists:tickets,id'],
            'due_date' => ['nullable', 'date'],
            'estimate' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'acceptance_criteria' => ['nullable', 'array', 'max:50'],
            'acceptance_criteria.*' => ['nullable', 'string', 'max:1000'],
            'technical_notes' => ['nullable', 'string', 'max:50000'],
            'expected_behavior' => ['nullable', 'string', 'max:20000'],
            'actual_behavior' => ['nullable', 'string', 'max:20000'],
            'steps_to_reproduce' => ['nullable', 'string', 'max:20000'],
            'label_ids' => ['nullable', 'array'],
            'label_ids.*' => ['integer', 'exists:labels,id'],
            'labels' => ['nullable', 'array'],
            'labels.*' => ['string', 'max:50'],
            'new_labels' => ['nullable', 'string', 'max:500'],
            'metadata' => ['nullable', 'array'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'assignee_id' => $this->input('assignee_id') ?: null,
            'sprint_id' => $this->input('sprint_id') ?: null,
            'parent_id' => $this->input('parent_id') ?: null,
            'estimate' => $this->input('estimate') === '' ? null : $this->input('estimate'),
        ]);
    }
}
