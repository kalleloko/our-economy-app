<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Staudenmeir\EloquentHasManyDeep\HasRelationships;
use Staudenmeir\EloquentHasManyDeep\HasOneDeep;

class Expense extends Model
{
    use HasFactory;
    use HasRelationships;


    public $timestamps = false;

    protected $fillable = [
        'transaction_id',
        'text',
        'amount',
        'debtor_user_id',
        'debtor_group_id',
        'creditor_user_id'
    ];

    public function transaction(): HasOne
    {
        return $this->hasOne(Transaction::class, localKey: 'transaction_id', foreignKey: 'id');
    }

    public function debtorUser(): HasOne
    {
        return $this->hasOne(User::class, localKey: 'debtor_user_id', foreignKey: 'id');
    }

    public function creditorUser(): HasOne
    {
        return $this->hasOne(User::class, localKey: 'creditor_user_id', foreignKey: 'id');
    }

    public function debtorGroup(): HasOne
    {
        return $this->hasOne(Group::class, localKey: 'debtor_group_id');
    }

    public function hasSameDebitorAs(Expense $expense): bool
    {
        return $this->debtor_user_id === $expense->debtor_user_id
            && $this->debtor_group_id === $expense->debtor_group_id;
    }

    public static function getDebtorName(string $type, int $id): string
    {
        if ($type === 'user' || $type === 'users') {
            return User::findCached($id)?->name ?? '';
        }
        return Group::findCached($id)?->name ?? '';
    }
}
