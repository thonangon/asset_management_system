<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class OrganizationResource extends JsonResource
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
            'indentifier'      => $this->indentifier,
            'name'             => $this->name,
            'slug'             => $this->slug,
            'address'          => $this->address,
            'description'      => $this->description,
            'logo'             => $this->logo && Storage::disk('public')->exists($this->logo)
                ? Storage::disk('public')->url($this->logo)
                : $this->logo,
            'departments_count' => $this->whenCounted('departments'),
            'locations_count'   => $this->whenCounted('locations'),
            'contact_email'    => $this->contact_email,
            'contact_phone'    => $this->contact_phone,
            'website'          => $this->website,
            'time_zone'        => $this->time_zone,
            'is_active'        => $this->is_active,

        ];
    }
}
