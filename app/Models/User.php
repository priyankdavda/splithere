<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'phone', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * A mobile number as typed ("+91 98765-43210") reduced to an optional leading + and digits only.
     */
    public static function normalizePhone(mixed $phone): ?string
    {
        if (! is_string($phone)) {
            return null;
        }

        $clean = preg_replace('/[^\d+]/', '', $phone);

        return $clean === '' ? null : $clean;
    }

    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }

    /**
     * Address of the profile photo, or null when the user has none. The timestamp makes browsers reload a new photo.
     */
    public function photoUrl(): ?string
    {
        return $this->photo_path
            ? route('users.photo', ['user' => $this->id, 'v' => $this->updated_at?->timestamp])
            : null;
    }

    /**
     * Groups this user can open.
     */
    public function expenseGroups(): BelongsToMany
    {
        return $this->belongsToMany(ExpenseGroup::class, 'expense_group_user')
            ->withPivot('role')
            ->withTimestamps();
    }
}
