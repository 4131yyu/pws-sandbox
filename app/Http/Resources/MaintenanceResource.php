<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MaintenanceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'asset_id' => $this->asset_id,
            'reported_by' => $this->reported_by,
            'issue_description' => $this->issue_description,
            'action_taken' => $this->action_taken,
            'status' => $this->status->value,
            'reported_at' => $this->reported_at?->toISOString(),
            'completed_at' => $this->completed_at?->toISOString(),
            'asset' => new AssetResource($this->whenLoaded('asset')),
            'reporter' => new UserResource($this->whenLoaded('reporter')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
