<?php

namespace App\Http\Resources;

use App\Infrastructure\Persistence\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
final class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role->value,
            'avatar' => $this->avatar,
            'has_google_oauth' => $this->google_id !== null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
