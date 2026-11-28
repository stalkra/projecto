<?php

namespace App\Http\Requests;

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
            'related_ticket_id' => ['required', 'integer', 'exists:tickets,id'],
            'type' => ['required', Rule::enum(RelationType::class)],
        ];
    }
}
