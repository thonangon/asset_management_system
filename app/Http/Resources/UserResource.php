<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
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
            'name' => $this->name,
            'email' => $this->email,
            'username' => $this->username,
            'status' => $this->status,
            'must_reset_password' => (bool) $this->must_reset_password,
            'email_verified_at' => $this->email_verified_at,
            'employee' => $this->whenLoaded('employee', fn () => $this->employee
                ? EmployeesResource::make($this->employee)
                : null),

        ];
    }
}
