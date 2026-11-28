<?php

namespace App\Http\Requests\Api;

use App\Enums\RelationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRelationRequest extends FormRequest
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
            'related_ticket_id' => ['nullable', 'integer', 'exists:tickets,id'],
            'related_ticket_key' => ['nullable', 'string', 'max:24'],
            'type' => ['required', Rule::enum(RelationType::class)],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if (! $this->filled('related_ticket_id') && ! $this->filled('related_ticket_key')) {
                $validator->errors()->add('related_ticket_id', 'Provide related_ticket_id or related_ticket_key.');
            }
        });
    }
}
