<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait HasCreator
{
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Only the person who made an entry may delete it. Entries from before authors were recorded
     * have nobody to claim them, so the group owner may remove those.
     */
    public function canBeDeletedBy(?User $user, bool $isGroupOwner): bool
    {
        return $this->created_by === null ? $isGroupOwner : $this->wasCreatedBy($user);
    }

    public function wasCreatedBy(?User $user): bool
    {
        return $user !== null && $this->created_by !== null && $this->created_by === $user->id;
    }
}
