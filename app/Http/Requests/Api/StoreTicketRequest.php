<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\StoreTicketRequest as BaseRequest;

class StoreTicketRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'project_id' => ['required', 'integer', 'exists:projects,id'],
        ]);
    }
}
