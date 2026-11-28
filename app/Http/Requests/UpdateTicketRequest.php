<?php

namespace App\Http\Requests;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\TicketType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTicketRequest extends FormRequest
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
            'title' => ['sometimes', 'required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:50000'],
            'type' => ['sometimes', Rule::enum(TicketType::class)],
            'priority' => ['sometimes', Rule::enum(TicketPriority::class)],
            'status' => ['sometimes', Rule::enum(TicketStatus::class)],
            'assignee_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'sprint_id' => ['sometimes', 'nullable', 'integer', 'exists:sprints,id'],
            'parent_id' => ['sometimes', 'nullable', 'integer', 'exists:tickets,id'],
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
        $nullable = ['assignee_id', 'sprint_id', 'parent_id'];

        foreach ($nullable as $field) {
            if ($this->has($field) && $this->input($field) === '') {
                $this->merge([$field => null]);
            }
        }

        if ($this->has('estimate') && $this->input('estimate') === '') {
            $this->merge(['estimate' => null]);
        }
    }
}
