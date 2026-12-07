<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostbackConfigResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'name' => $this->name,

            'campaign_id' => $this->campaign_id,

            'campaign_name' => $this->whenLoaded(
                'campaign',
                fn () => $this->campaign?->name
            ),

            'type' => $this->campaign_id === null
                ? 'global'
                : 'campaign',

            'url' => $this->url,

            'method' => $this->method->value,

            'events' => $this->events,

            'has_headers' => !empty($this->headers),

            'has_body' => !empty($this->body),

            'is_active' => $this->is_active,

            'max_attempts' => $this->max_attempts,

            'timeout' => $this->timeout,

            'created_at' => $this->created_at?->toDateTimeString(),

            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}