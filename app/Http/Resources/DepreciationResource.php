<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DepreciationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $asset = $this->relationLoaded('asset') ? $this->asset : null;
        $assetCost = (float) ($asset?->purchase_cost ?? 0);
        $annualDepreciation = (float) $this->depreciation_amount;
        $bookValue = (float) $this->closing_book_value;

        return [
            'id'                  => $this->id,
            'asset_id'            => $this->asset_id,
            'asset'               => new AssetResource($this->whenLoaded('asset')),
            'period_start'        => $this->period_start?->toDateString(),
            'period_end'          => $this->period_end?->toDateString(),
            'opening_book_value'  => $this->opening_book_value,
            'depreciation_amount' => $this->depreciation_amount,
            'closing_book_value'  => $this->closing_book_value,
            'annual_depreciation' => $this->depreciation_amount,
            'accumulated_depreciation' => $asset
                ? round(max(0, $assetCost - $bookValue), 2)
                : null,
            'book_value' => $this->closing_book_value,
            'depreciation_percentage' => $assetCost > 0
                ? round(($annualDepreciation / $assetCost) * 100, 2)
                : null,
            'method'              => $this->method,
            'user_id'             => $this->user_id,
        ];
    }
}