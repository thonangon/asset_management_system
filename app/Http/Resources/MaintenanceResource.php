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
            'id'                 => $this->id,
            'asset_id'           => $this->assetId,
            'maintenance_date'   => $this->maintenanceDate,
            'type'               => $this->type,
            'performed_by'       => $this->performedBy,
            'description'        => $this->description,
            'cost'               => $this->cost,
            'result'             => $this->result,
            'next_due_date'      => $this->nextDueDate,
            'created_by_user_id' => $this->createbyUserId,
            'asset'              => $this->whenLoaded('asset', fn () => $this->asset ? [
                'id'        => $this->asset->id,
                'asset_tag' => $this->asset->asset_tag,
                'name'      => $this->asset->name,
            ] : null),
            'created_by'         => $this->whenLoaded('createdByUser', fn () => $this->createdByUser ? [
                'id'    => $this->createdByUser->id,
                'name'  => $this->createdByUser->name,
                'email' => $this->createdByUser->email,
            ] : null),
        ];
    }
}
