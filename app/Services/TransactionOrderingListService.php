<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Support\Collection;

class TransactionOrderingListService
{
    public Collection $order;

    private array $balanceGapFromPrevious = [];
    private array $otherGuesses = [];
    private ?float $lastItemsBalance = null;

    private function __construct(
        private Collection $transactions,
        private Collection $byPrevBalance,
        private Collection $byBalance
    ) {
        $this->order = collect();
    }

    public function getSortedTransactions(): Collection
    {
        return $this->order;
    }

    public function setLastItemsBalance(float|null $balance): void
    {
        $this->lastItemsBalance = $balance;
    }

    public function getBalanceGapFromPrevious(): array
    {
        return $this->balanceGapFromPrevious;
    }

    public function hasBalanceGapFromPrevious(int $index): bool
    {
        return array_key_exists($index, $this->balanceGapFromPrevious);
    }

    public function getOtherGuessesAtIndex(int $index): ?array
    {

        return $this->otherGuesses[$index] ?? null;
    }

    public function __clone()
    {
        $this->transactions = clone $this->transactions;
        $this->byPrevBalance = clone $this->byPrevBalance;
        $this->byBalance = clone $this->byBalance;
        $this->order = clone $this->order;
    }

    static function print(Collection $transactions, $separator = PHP_EOL): string
    {
        return $separator . $transactions->implode(
            fn ($t, $key) => is_a($t, Transaction::class) ?
                "{$key}: (\"{$t->text}\", {$t->amount} {$t->balance})" : '[not a transaction]',
            $separator
        );
    }
    static function printFull(Collection $transactions, $separator = PHP_EOL): string
    {
        return $separator . $transactions->implode(
            fn ($t, $key) => is_a($t, Transaction::class) ?
                "{$key}: ({$t->value_date}, \"{$t->text}\", {$t->amount} {$t->balance})" : '[not a transaction]',
            $separator
        );
    }

    public function printCurrentOrder($separator = PHP_EOL)
    {
        return 'order:' . self::print($this->order, $separator);
    }

    public function printCurrentTransactions($separator = PHP_EOL)
    {
        return 'transactions:' . self::print($this->transactions, $separator);
    }

    public function printCurrent()
    {
        $trans = explode(PHP_EOL, $this->printCurrentTransactions());
        $order = explode(PHP_EOL, $this->printCurrentOrder());
        $res = '';
        while ($line = (self::pad(array_shift($trans) ?? '', 40) . array_shift($order) ?? '')) {
            $res .= $line . PHP_EOL;
            if (empty(trim($line))) {
                break;
            }
        }
        return $res;
    }

    public static function pad($input, $pad_length, $pad_string = ' ', $pad_type = STR_PAD_RIGHT)
    {
        $diff = strlen($input) - mb_strlen($input);
        return str_pad($input, $pad_length + $diff, $pad_string, $pad_type);
    }

    static function printOrders(Collection $orders, $separator = PHP_EOL): string
    {
        return $orders->implode(fn ($list, $key) => $separator . $key . ': ' . self::print($list->order, $separator), $separator);
    }

    private static function groupByBalance(Collection $transactions): array
    {
        $byPrevBalance  = collect();
        $byBalance = collect();

        foreach ($transactions as $i => $transaction) {
            $prev_bal = $transaction->previousTransactionsBalance();
            $ex = $byPrevBalance->get($prev_bal, []);
            $ex[$i] = $i;
            $byPrevBalance->put($prev_bal, $ex);

            $bal = $transaction->balance;
            $ex2 = $byBalance->get($bal, []);
            $ex2[$i] = $i;
            $byBalance->put($bal, $ex2);
        }
        return [$byPrevBalance, $byBalance];
    }

    private static function handleSingularTransactionList(Collection $transactions, ?float $prevBalance): Collection
    {
        $list = new static($transactions, collect(), collect());
        $list->setLastItemsBalance($prevBalance);
        $list->append(0);
        $res = collect();
        $res->push($list);
        return $res;
    }
    static $total_it = 0;

    public static function makeValidOrders(Collection $transactions, ?float $prevBalance = null): Collection
    {
        if ($transactions->count() === 1) {
            return self::handleSingularTransactionList($transactions, $prevBalance);
        }
        [$byPrevBalance, $byBalance] = self::groupByBalance($transactions);
        $list = new static($transactions, $byPrevBalance, $byBalance);
        $list->setLastItemsBalance($prevBalance);
        $possibleOrders = collect();
        $possibleOrders->push($list);

        while (!self::allAreDone($possibleOrders)) {
            foreach ($possibleOrders as $i => $list) {

                if ($list->isDone()) {
                    continue;
                }
                $list = $possibleOrders->pull($i);
                $candidates = $list->getNextIndexCandidates();
                if (count($candidates) === 1) {
                    foreach ($candidates as $index) {
                        $list->append($index);
                        $possibleOrders->push($list);
                    }
                } else {
                    foreach ($candidates as $index) {
                        $newList = clone $list;
                        $newList->append($index, $candidates);
                        $possibleOrders->push($newList);
                    }
                }
            }
        }
        if ($possibleOrders->count() > 1) {
            $possibleOrders = self::sortByMostLikely($possibleOrders);
        }
        return $possibleOrders;
    }

    private static function sortByMostLikely(Collection $possibleOrders): Collection
    {
        $sortedByGuessGap = $possibleOrders->sortBy(fn (TransactionOrderingListService $list) => $list->getTotalGuessGap());
        return $sortedByGuessGap;
    }

    /**
     *
     * @param Collection $lists
     * @return boolean
     */
    public static function allAreDone(Collection $lists): bool
    {
        return $lists->every(fn ($list) => $list->isDone());
    }

    public function isDone(): bool
    {
        return $this->transactions->isEmpty();
    }

    public function append(int $index, array $otherGuesses = []): void
    {
        $transaction = $this->transactions->pull($index);
        $atNewIndex = $this->order->count();
        $this->order->push($transaction);
        $prevTransactionsCalculatedBalance = $transaction->previousTransactionsBalance();
        $this->removeFromGroupedList('byBalance', $index, $transaction->balance);
        $this->removeFromGroupedList('byPrevBalance', $index, $prevTransactionsCalculatedBalance);

        if ($otherGuesses || $prevTransactionsCalculatedBalance != $this->lastItemsBalance) {
            $this->balanceGapFromPrevious[$atNewIndex] = is_null($this->lastItemsBalance) ?
                null :
                abs($this->lastItemsBalance - $transaction->balance);
        }
        if ($otherGuesses) {
            $this->otherGuesses[$atNewIndex] = array_filter(
                array_map(fn ($i) => $i === $atNewIndex ?
                    null :
                    $this->transactions->get($i, null), $otherGuesses)
            );
        }
        $this->lastItemsBalance = $transaction->balance;
    }

    public function getTotalGuessGap(): float
    {
        return array_sum($this->balanceGapFromPrevious);
    }

    private function removeFromGroupedList(string $group, int $indexToRemove, float $groupedByValue): void
    {
        $array = $this->$group->get($groupedByValue, null);
        if (is_null($array)) {
            return;
        }
        unset($array[$indexToRemove]);
        if (empty($array)) {
            $this->$group->forget($groupedByValue);
        } else {
            $this->$group->put($groupedByValue, $array);
        }
    }

    private function getNextIndexCandidates(): array
    {
        if (
            !is_null($this->lastItemsBalance) &&
            ($found = $this->byPrevBalance->get($this->lastItemsBalance, []))
        ) {
            // found 1 or more candidates with correct balance mapping
            return $found;
        }
        // either lastItemsBalance is now null (meaning we're looking at the first item in the list), or
        // no previous item was found (meaning there was a gap in the list)
        // Find transactions whose "previousTransactionsBalance" is not in the list of balances,
        // i.e. transactions that are not preceded by any other transaction in the list
        $res = $this->transactions->filter(
            fn ($t) => $this->byBalance->get($t->previousTransactionsBalance(), false) === false
        );

        if ($res->isEmpty()) {
            // list is ambigous (circular, could be a-b-c, b-c-a or c-b-a), so
            // all transactions are considered valid
            $res = $this->transactions;
        }
        // found 1 or more candidates with either incorrect balance mapping, or because
        // of being the first in the list ()
        // if (is_null($this->lastItemsBalance)) {
        //     $this->startingbalanceGapFromPrevious = $res->keys()->toArray();
        // }
        return $res->keys()->toArray();
    }
}
