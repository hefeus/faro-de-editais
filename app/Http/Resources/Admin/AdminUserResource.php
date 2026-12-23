<?php

namespace App\Http\Resources\Admin;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class AdminUserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'verificado' => $this->email_verified_at !== null,
            'is_admin' => $this->is_admin,
            'suspended_at' => $this->suspended_at?->toIso8601String(),
            'last_seen_at' => $this->last_seen_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'alertas' => (int) ($this->alerts_count ?? 0),
            'pode_suspender' => $request->user()?->can('suspend', $this->resource) ?? false,
        ];
    }
}
