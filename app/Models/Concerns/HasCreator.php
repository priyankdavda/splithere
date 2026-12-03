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

    public function wasCreatedBy(?User $user): bool
    {
        return $user !== null && $this->created_by !== null && $this->created_by === $user->id;
    }
}
