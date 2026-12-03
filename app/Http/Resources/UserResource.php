<?php

namespace App\Http\Resources;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Support\Impersonation;
use App\Support\TwoFactorRequirement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $canManageUsers = $this->resource->can('viewAny', User::class);
        $canManageSettings = $this->resource->can('update', Setting::class);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified' => $this->email_verified_at !== null,
            'avatar_url' => $this->avatar_path ? Storage::disk('public')->url($this->avatar_path) : null,
            'theme_mode' => $this->theme_mode,
            'theme_accent' => $this->theme_accent,
            'locale' => $this->locale,
            'roles' => $this->roles->pluck('name')->values()->all(),
            'two_factor_enabled' => $this->two_factor_confirmed_at !== null,
            'two_factor_required' => TwoFactorRequirement::appliesTo($this->resource),
            'can' => [
                'access_admin' => $canManageUsers || $canManageSettings,
                'manage_users' => $canManageUsers,
                'manage_settings' => $canManageSettings,
                'view_roles' => $this->resource->can('viewAny', Role::class),
            ],
            'impersonator' => $this->impersonatorPayload(),
            'created_at' => $this->created_at,
        ];
    }

    /**
     * The admin impersonating this user through the current token, if any.
     *
     * @return array{id: int, name: string}|null
     */
    protected function impersonatorPayload(): ?array
    {
        $impersonator = Impersonation::impersonatorOf($this->resource);

        return $impersonator ? ['id' => $impersonator->id, 'name' => $impersonator->name] : null;
    }
}
