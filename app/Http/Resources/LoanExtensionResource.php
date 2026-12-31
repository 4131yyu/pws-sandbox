<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoanExtensionResource extends JsonResource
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
            'loan_id' => $this->loan_id,
            'requested_due_date' => $this->requested_due_date?->toDateString(),
            'reason' => $this->reason,
            'status' => $this->status->value,
            'processed_by' => $this->processed_by,
            'loan' => new LoanResource($this->whenLoaded('loan')),
            'processor' => $this->whenLoaded(
                'processor',
                fn () => $this->processor === null ? null : new UserResource($this->processor),
            ),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
