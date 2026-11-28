<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttachmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ticket_id' => $this->ticket_id,
            'comment_id' => $this->comment_id,
            'original_name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'size' => (int) $this->size,
            'human_size' => $this->humanSize(),
            'uploader' => new UserResource($this->whenLoaded('uploader')),
            'download_url' => $request->is('api/*')
                ? route('api.v1.attachments.download', ['ticket' => $this->ticket_id, 'attachment' => $this->id])
                : route('attachments.download', $this->resource),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
