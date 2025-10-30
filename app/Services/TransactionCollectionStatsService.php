<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Support\Collection;


class TransactionCollectionStatsService
{

    private Collection $currentSubset;

    private bool $needsFiltering = false;

    private array $filters = [];

    public function __construct(private Collection $transactions)
    {
        $this->currentSubset = $this->transactions;
    }

    public function total()
    {
        return $this->getSubset()->sum('amount');
    }

    public function count()
    {
        return $this->getSubset()->count();
    }

    public function average()
    {
        return $this->count() ? $this->total() / $this->count() : 0;
    }

    public function onlyIncomes()
    {
        $this->filters['direction'] = fn ($t) => $t->amount > 0;
        $this->needsFiltering = true;
        return $this;
    }
    public function onlyExpenses()
    {
        $this->filters['direction'] = fn ($t) => $t->amount < 0;
        $this->needsFiltering = true;
        return $this;
    }

    private function getSubset()
    {
        if ($this->needsFiltering) {
            $newSubset = $this->transactions;
            foreach ($this->filters as $filter_cb) {
                $newSubset = $newSubset->filter($filter_cb);
            }
            $this->currentSubset = $newSubset;
            $this->needsFiltering = false;
        }
        return $this->currentSubset;
    }
}
