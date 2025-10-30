<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use App\Models\Group;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class TransactionQueryService
{
    public string $orderBy;

    public string $order;

    public string $dateQuery = '';

    public array $dateSpan = ['start' => '', 'end' => ''];

    public int $perPage = 25;

    public string $timeUnit = '';

    public string $humanDate = '';

    private Carbon $carbonDate;


    public function init(array $params): void
    {
        $this->orderBy = $params['order_by'] ?? 'value_date';
        $this->order = $params['order'] ?? $this->defaultOrderForColumn($this->orderBy);
        $dateQuery = $params['date'] ?? '';
        try {
            $this->carbonDate = Carbon::parse($dateQuery)->setYear($dateQuery);
            $this->dateQuery = $this->carbonDate->isValid() ? $dateQuery : '';
        } catch (\Throwable $th) {
        }
        $this->timeUnit = match (strlen($this->dateQuery)) {
            4 => 'year',
            7 => 'month',
            10 => 'day',
            default => ''
        };
        $this->humanDate = $this->dateQuery ? match ($this->timeUnit) {
            'year' => 'År ' . $this->dateQuery,
            'month' => $this->carbonDate->format('F Y'),
            'day' => $this->carbonDate->format('j F Y'),
            default => ''
        }
            : '';
        $this->dateSpan = $this->calculateDateSpan();
        $this->perPage = $this->dateQuery ?
            Transaction::whereBetween('purchase_date', [$this->dateSpan['start'], $this->dateSpan['end']])->count()
            : ($params['perPage'] ?? 25);
    }

    public function dateForFirstTransaction(): string
    {
        return Transaction::orderBy('purchase_date', 'ASC')->first()->purchase_date;
    }
    public function allTransactionsQuery(array $params)
    {
        $q = Transaction::with(['account', 'expenses'])
            ->orderBy($this->orderBy, $this->order);

        if ($params['expenses-for-user'] ?? '') {
            $q = $this->filterByUsersExpenses($q, User::find($params['expenses-for-user']));
        }

        if (
            ($debtorType = $params['debtor-type'] ?? '') &&
            ($debtorId = $params['debtor-id'] ?? '')
        ) {
            if ($debtorType === 'users') {
                $q->whereRelation('expenses', 'debtor_user_id', $debtorId);
                $q->whereRelation('expenses', 'debtor_group_id', null);
            } else {
                $q->whereRelation('expenses', 'debtor_group_id', $debtorId);
            }
            // $q->whereRelation('expenses', 'debtor_group_id', null);
        }

        if ($this->isDateColumn($this->orderBy)) {
            $q = $q->orderBy('balance', $this->getReverseOrderFrom());
        }

        if ($params['search'] ?? '') {
            $q = Transaction::addSearchStringToQuery($q, $params['search']);
        }
        if ($this->dateQuery) {
            $yearQuery = substr($this->dateQuery, 0, 4);
            $monthQuery = substr($this->dateQuery, 5, 2);
            $dateQuery = substr($this->dateQuery, 8, 2);
            if ($yearQuery) {
                $q->whereYear('purchase_date', $yearQuery);
            }
            if ($monthQuery) {
                $q->whereMonth('purchase_date', $monthQuery);
            }
            if ($dateQuery) {
                $q->whereDay('purchase_date', $dateQuery);
            }
        }
        return $q;
    }

    public function shouldPaginate(): bool
    {
        return !$this->dateQuery;
    }

    public function getTableHeadings(): array
    {
        $res = Transaction::getFields()->all();
        unset($res['uploaded_by']);
        unset($res['value_date']);
        unset($res['accounting_date']);
        unset($res['accountOwner']);
        foreach ($res as $column => $field) {
            $order = $this->orderBy === $column ?
                $this->getReverseOrderFrom() :
                $this->defaultOrderForColumn($column);
            $params = array_merge(
                request()->all(),
                [
                    'order_by' => $column,
                    'order' => $order
                ]
            );
            $url = url()->current() . '?' . http_build_query($params);
            $orderSymbol = $order === 'asc' ? '▲' : '▼';
            $orderClass = $this->orderBy === $column ? '' : 'show-on-hover';
            $res[$column] = "{$field['name']} <a class=\"order-icon {$orderClass}\" href=\"{$url}\">{$orderSymbol}</a>";
            // $res[$key] = method_exists($this, 'filter_' . $res) ? $this->{'filter_' . $res}($res) : $res;
        }
        return $res;
    }

    public function getExpensesForUser(User $user): Collection
    {
        $usersExpences = collect();
        $transactions = $this->filterByUsersExpenses(
            Transaction::with(['expenses']),
            $user
        )->get();

        foreach ($transactions as $transaction) {
            // $expensesToMerge = $transaction->expenses
            $usersExpences = $usersExpences->merge(
                $transaction->expenses->filter(
                    fn ($e) => $e->debtor_user_id !== $e->creditor_user_id
                )
            );
        }
        $groupedByDebtors = $usersExpences->groupBy(
            fn ($e) => $e->debtor_user_id == $user->id ?
                $e->creditor_user_id : ($e->creditor_user_id == $user->id ? $e->debtor_user_id : 'other')
        );
        $byUsers = $groupedByDebtors->map(
            function ($expenses, $id) use ($user) {
                $byGroups = $expenses->filter(fn ($e) => $e->debtor_group_id)->groupBy('debtor_group_id');
                $individual = $expenses->filter(fn ($e) => !$e->debtor_group_id);
                return collect([
                    'user' => User::find($id),
                    'personal' => collect([
                        ...$this->expensesSum($individual, $user),
                        'expenses' => $this->groupExpensesByObligeeType($individual, $user)
                    ]),
                    'byGroups' => $byGroups->map(
                        fn ($expensesForGroup, $id) => [
                            'group' => Group::find($id),
                            ...$this->expensesSum($expensesForGroup, $user),
                            'expenses' => $this->groupExpensesByObligeeType($expenses, $user)
                        ]
                    ),
                    ...$this->expensesSum($expenses, $user),
                ]);
            }
        );
        return collect([
            ...$this->expensesSum($usersExpences, $user),
            'byUsers' => $byUsers,
            'usersString' => $this->stringifyUsers($byUsers)
        ]);
    }

    private function stringifyUsers(Collection $byUsers): string
    {
        if ($byUsers->count() === 0) {
            return '';
        }
        $printEachUsersBalance = $byUsers->count() > 1;
        return $byUsers->implode(
            fn ($expense) => $this->stringifyExpenseUser($expense, $printEachUsersBalance),
            ', '
        );
    }

    private function stringifyExpenseUser(Collection $expense, bool $includeAmount = true): string
    {
        $amount = ($includeAmount ? ' ' . $expense['balance'] . ' kr ' : '');
        $dir = ($expense['balanceDir'] === 'credit' ? 'av ' : 'till ');
        return $amount . $dir . $expense['user']->name;
    }
    private function expensesSum(Collection $expenses, User $user): array
    {
        $debts = $expenses->filter(fn ($e) => $e->debtor_user_id == $user->id);
        $credits = $expenses->filter(fn ($e) => $e->creditor_user_id == $user->id);
        $debtSum = $debts->sum('amount');
        $creditSum = $credits->sum('amount');
        $balance = $creditSum - $debtSum;
        return [
            'debts' => $debtSum,
            'credits' => $creditSum,
            'balance' => abs($balance),
            'balanceDir' => $balance < 0 ? 'credit' : 'debt',
            'balanceSign' => $balance < 0 ? '' : '-'
        ];
    }

    /**
     * a function to group expenses by the type of the user
     *
     * @param Collection $expenses
     * @param User $user
     * @return Collection
     */
    private function groupExpensesByObligeeType(Collection $expenses, User $user): Collection
    {
        return $expenses->groupBy(fn ($e) => $e->debtor_user_id == $user->id ? 'as_debtor' : 'as_creditor');
    }

    private function getReverseOrderFrom(string $order = ''): string
    {
        $order = $order ?: $this->order;
        return $order === 'asc' ? 'desc' : 'asc';
    }

    public function filterByUsersExpenses(Builder $query, User $user)
    {
        return $query->whereHas(
            'expenses',
            function ($q) use ($user) {
                $q->where('creditor_user_id', $user->id)
                    ->orWhere('debtor_user_id', $user->id);
            }
        );
    }

    public function isDateColumn(string $column): bool
    {
        return in_array($column, ['accounting_date', 'value_date', 'purchase_date']);
    }

    private function defaultOrderForColumn(string $column)
    {
        return $this->isDateColumn($column) ? 'desc' : 'asc';
    }

    private function calculateDateSpan(): array
    {

        if (!$this->timeUnit) {
            return ['start' => '', 'end' => ''];
        }

        $startDate = $this->carbonDate->copy();
        $endDate = $this->carbonDate->copy();
        $start = match ($this->timeUnit) {
            'year' => $startDate->startOfYear(),
            'month' => $startDate->startOfMonth(),
            'day' => $startDate,
            default => null
        };
        $end = match ($this->timeUnit) {
            'year' => $endDate->endOfYear(),
            'month' => $endDate->endOfMonth(),
            'day' => $endDate,
            default => null
        };
        return ['start' => $start->format('Y-m-d'), 'end' => $end->format('Y-m-d')];
    }
}
