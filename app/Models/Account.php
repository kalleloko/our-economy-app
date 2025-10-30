<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Account extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'owner_id',
        'name',
        'bank',
    ];

    public function owner(): HasOne
    {
        return $this->hasOne(User::class, foreignKey: 'id', localKey: 'owner_id');
    }

    public function isUsersDefaultAccount(?User $user = null): bool
    {
        if (!$user) {
            /** @var User|null $user */
            $user = auth()->user();
        }
        return ($user->getMeta('default_account') ?? 0) == $this->id;
    }
}
