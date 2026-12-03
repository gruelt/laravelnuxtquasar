<?php

namespace App\Http\Resources;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * A user row of the admin users list, with whether the acting user may edit its roles.
 *
 * @mixin User
 */
class AdminUserResource extends UserResource
{
    /**
     * Whether the acting user manages roles without a level restriction (admins).
     */
    protected bool $actorIsUnrestricted = false;

    /**
     * The acting user's highest role level, used when restricted.
     */
    protected int $actorLevel = 0;

    /**
     * Set the acting user's role level; null means unrestricted (admin).
     */
    public function forActorLevel(?int $actorLevel): static
    {
        $this->actorIsUnrestricted = $actorLevel === null;
        $this->actorLevel = $actorLevel ?? 0;

        return $this;
    }

    /**
     * Build a collection whose rows all share the acting user's precomputed level.
     */
    public static function collectionForActorLevel(mixed $resource, ?int $actorLevel): AnonymousResourceCollection
    {
        $collection = static::collection($resource);

        $collection->collection->each(fn (self $row): static => $row->forActorLevel($actorLevel));

        return $collection;
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $targetLevel = (int) $this->roles->max('level');

        return [
            ...parent::toArray($request),
            'can_edit_roles' => $this->actorIsUnrestricted || $targetLevel < $this->actorLevel,
            'can_impersonate' => $this->actorIsUnrestricted
                && $this->id !== $request->user()?->id
                && ! $this->roles->contains('name', Role::Admin),
        ];
    }

    /**
     * Rows of the admin list never describe the acting token.
     *
     * @return array{id: int, name: string}|null
     */
    protected function impersonatorPayload(): ?array
    {
        return null;
    }
}
