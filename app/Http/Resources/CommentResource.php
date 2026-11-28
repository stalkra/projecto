<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ticket_id' => $this->ticket_id,
            'parent_id' => $this->parent_id,
            'body' => $this->body,
            'author' => new UserResource($this->whenLoaded('user')),
            'edited_at' => $this->edited_at?->toIso8601String(),
            'is_edited' => $this->isEdited(),
            'attachments' => AttachmentResource::collection($this->whenLoaded('attachments')),
            'replies' => CommentResource::collection($this->whenLoaded('replies')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
