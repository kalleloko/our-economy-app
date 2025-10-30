<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, CachedGetters;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class);
    }

    public function meta(): HasMany
    {
        return $this->hasMany(UserMeta::class);
    }

    public function getContacts(): array
    {
        $users = User::all()->filter(function ($user) {
            return $user->id !== $this->id;
        });
        return [
            'users' => $users ?? collect(),
            'groups' => $this->groups ?? collect()
        ];
    }

    public function setDefaultAccount(int $accountId): void
    {
        $this->meta()->updateOrCreate(
            ['name' => 'default_account'],
            ['value' => $accountId]
        );
    }

    public function getMeta(?string $name = null): mixed
    {
        if ($name) {
            return $this->meta()->where('name', $name)->first()?->value;
        }
        return $this->meta;
    }
}
