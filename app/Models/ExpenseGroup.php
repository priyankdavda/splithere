<?php

namespace App\Models;

use App\Notifications\GroupNotice;
use Database\Factories\ExpenseGroupFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ExpenseGroup extends Model
{
    /** @use HasFactory<ExpenseGroupFactory> */
    use HasFactory, SoftDeletes;

    public const ROLE_OWNER = 'owner';

    public const ROLE_MEMBER = 'member';

    protected $fillable = ['name', 'description', 'currency'];

    public function members(): HasMany
    {
        return $this->hasMany(Member::class)->orderBy('name');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(Settlement::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    /**
     * Login accounts that can open this group.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'expense_group_user')
            ->withPivot('role')
            ->withTimestamps()
            ->orderBy('users.name');
    }

    /**
     * Switch the invite link on (or replace it with a fresh one, which kills the old link).
     */
    public function refreshInviteToken(): string
    {
        $this->forceFill(['invite_token' => Str::random(40)])->save();

        return $this->invite_token;
    }

    public function disableInvite(): void
    {
        $this->forceFill(['invite_token' => null])->save();
    }

    /**
     * Give the account access and tie it to a member entry: an unlinked member with the same name
     * (left over from an earlier removal), else a brand-new member. Any join request of theirs is cleared.
     */
    public function addUser(User $user): Member
    {
        return DB::transaction(function () use ($user): Member {
            $member = $this->members()
                ->whereNull('user_id')
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($user->name)])
                ->lockForUpdate()
                ->first();

            $this->users()->attach($user->id, ['role' => self::ROLE_MEMBER]);
            $this->joinRequests()->where('user_id', $user->id)->delete();

            if ($member) {
                $member->update(['user_id' => $user->id]);

                return $member;
            }

            $name = $user->name;

            if ($this->members()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->exists()) {
                $name = "{$user->name} ({$user->email})";
            }

            return $this->members()->create(['name' => $name, 'user_id' => $user->id]);
        });
    }

    /**
     * Tell people about something in this group through the notification bell. The signed-in user is never told about their own action.
     *
     * @param  iterable<User>  $users
     * @param  string  $path  Path inside the app to open when the notification is clicked.
     */
    public function notifyUsers(iterable $users, string $title, string $body, string $path, string $icon = '🔔'): void
    {
        foreach ($users as $user) {
            if ($user->id !== auth()->id()) {
                $user->notify(new GroupNotice($title, $body, $path, $icon));
            }
        }
    }

    public function joinRequests(): HasMany
    {
        return $this->hasMany(JoinRequest::class);
    }

    public function hasAccess(User $user): bool
    {
        return $this->users()->whereKey($user->getKey())->exists();
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->users()
            ->whereKey($user->getKey())
            ->wherePivot('role', self::ROLE_OWNER)
            ->exists();
    }

    /**
     * Record an entry in this group's activity log, attributed to the signed-in user.
     *
     * @param  array<string, mixed>  $properties
     */
    public function logActivity(string $action, string $description, array $properties = []): ActivityLog
    {
        return $this->activityLogs()->create([
            'user_id' => auth()->id(),
            'action' => $action,
            'description' => $description,
            'properties' => $properties ?: null,
        ]);
    }

    public function formatMoney(float|int|string $amount): string
    {
        return $this->currency.' '.number_format((float) $amount, 2);
    }
}
