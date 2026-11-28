<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\StoreTicketRequest as BaseRequest;

class StoreSubTicketRequest extends BaseRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['parent_id']);

        return $rules;
    }
}
