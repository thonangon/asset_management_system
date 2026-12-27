<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WarrantyResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'asset_id'         => $this->asset_id,
            'asset'            => new AssetResource($this->whenLoaded('asset')),
            'provider'         => $this->provider,
            'start_date'       => $this->start_date?->toDateString(),
            'end_date'         => $this->end_date?->toDateString(),
            'coverage_details' => $this->coverage_details,
            'policy_number'    => $this->policy_number,
            'status'           => $this->currentStatus(),
            'created_by_user_id' => $this->created_by_user_id,
        ];
    }
}