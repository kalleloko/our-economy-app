<?php

namespace Tests\Unit;

use App\Models\Transaction;
use Illuminate\Support\Collection;
// use PHPUnit\Framework\TestCase;
use Tests\TestCase;

class TransactionsTest extends TestCase
{
    public function test_that_simple_list_can_be_sorted(): void
    {
        $sortable = $this->getSortableTransactions();
        $sorted = Transaction::sort($sortable);
        $this->assertEquals(
            $this->joinTransactions($sortable),
            $sorted->implode([__CLASS__, 'transaction_test_output'], ' ')
        );
    }

    public function test_that_accounting_date_sorting_works(): void
    {
        $sortable = $this->getTransactionsThatMustBeOrderedByAccountingDate();
        $sorted = Transaction::sort($sortable);
        $this->assertEquals(
            $this->joinTransactions($sortable),
            $sorted->implode([__CLASS__, 'transaction_test_output'], ' ')
        );
    }
    public function test_that_back_reference_sorting_works(): void
    {
        $sortable = $this->getTransactionsThatMustBeSortedWithBackReference();
        $sorted = Transaction::sort($sortable);
        $this->assertEquals(
            $this->joinTransactions($sortable),
            $sorted->implode([__CLASS__, 'transaction_test_output'], ' ')
        );
    }

    public function test_that_an_ambigous_list_gets_all_sorting_solutions_provided_first_balance(): void
    {
        $transactions = $this->getAmbigousTransactions();
        $ordered_lists = Transaction::sortByBalance($transactions, 1200);
        $this->assertEqualsCanonicalizing(
            $ordered_lists->map(fn ($list) => $list->order->implode([__CLASS__, 'transaction_test_output'], ' '))->toArray(),
            [
                '0 1 2 3',
                '0 3 2 1',
                '2 1 0 3',
                '2 3 0 1'
            ]
        );
    }

    public function test_that_an_ambigous_list_gets_all_sorting_solutions(): void
    {
        $transactions = $this->getAmbigousTransactions();
        $ordered_lists = Transaction::sortByBalance($transactions);
        $this->assertEqualsCanonicalizing(
            $ordered_lists->map(fn ($list) => $list->order->implode([__CLASS__, 'transaction_test_output'], ' '))->toArray(),
            [
                '0 1 2 3',
                '0 3 2 1',
                '1 0 3 2',
                '1 2 3 0',
                '2 1 0 3',
                '2 3 0 1',
                '3 0 1 2',
                '3 2 1 0',
            ]
        );
    }

    public function test_that_an_ambigous_list_can_be_sorted(): void
    {
        $transactions = $this->getAmbigousTransactions();
        $sorted = Transaction::sort($transactions);
        $this->assertContains(
            $sorted->implode([__CLASS__, 'transaction_test_output'], ' '),
            [
                '0 1 2 3',
                '0 3 2 1',
                '1 0 3 2',
                '1 2 3 0',
                '2 1 0 3',
                '2 3 0 1',
                '3 0 1 2',
                '3 2 1 0',
            ]
        );
    }

    public function test_that_simple_merging_works(): void
    {
        $sortable = $this->getSortableTransactions();
        $merged = $this->splitAndMerge($sortable);

        $this->assertEquals(
            $this->joinTransactions($merged),
            $merged->implode([__CLASS__, 'transaction_test_output'], ' ')
        );
    }

    public function test_that_list_with_duplicate_balances_can_be_sorted(): void
    {
        $sortable = $this->getTransactionsWithDuplicateBalances();
        $sorted = Transaction::sort($sortable);
        $this->assertEquals(
            $this->joinTransactions($sortable),
            $sorted->implode([__CLASS__, 'transaction_test_output'], ' ')
        );
    }

    public function test_that_list_with_duplicate_balances_can_be_merged(): void
    {
        $trans = $this->getTransactionsWithDuplicateBalances();
        $merged = $this->splitAndMerge($trans);

        $this->assertEquals(
            $this->joinTransactions($merged),
            $merged->implode([__CLASS__, 'transaction_test_output'], ' ')
        );
    }

    public function test_that_a_list_with_a_gap_can_be_sorted(): void
    {
        $sortable = $this->getTransactionsWithAGap();
        $sorted = Transaction::sort($sortable);
        $this->assertEquals(
            $this->joinTransactions($sortable),
            $sorted->implode([__CLASS__, 'transaction_test_output'], ' ')
        );
    }

    public function test_that_a_list_with_gap_between_dates_can_be_sorted(): void
    {
        $sortable = $this->getTransactionsWithGapBetweenDates();
        $sorted = Transaction::sort($sortable);
        $this->assertEquals(
            $this->joinTransactions($sortable),
            $sorted->implode([__CLASS__, 'transaction_test_output'], ' ')
        );
    }

    public function test_that_a_list_with_a_gap_can_be_merged(): void
    {
        $trans = $this->getTransactionsWithAGap();
        $merged = $this->splitAndMerge($trans);

        $this->assertEquals(
            $this->joinTransactions($merged),
            $merged->implode([__CLASS__, 'transaction_test_output'], ' ')
        );
    }

    public function test_that_list_with_duplicate_balances_and_gap_can_be_sorted(): void
    {
        $sortable = $this->getTransactionsWithDuplicateBalancesAndGap();
        $sorted = Transaction::sort($sortable);
        $this->assertEquals(
            $this->joinTransactions($sortable),
            $sorted->implode([__CLASS__, 'transaction_test_output'], ' ')
        );
    }

    public function test_that_list_with_duplicate_balances_and_gap_can_be_merged(): void
    {
        $trans = $this->getTransactionsWithDuplicateBalancesAndGap();
        $merged = $this->splitAndMerge($trans);

        $this->assertEquals(
            $this->joinTransactions($merged),
            $merged->implode([__CLASS__, 'transaction_test_output'], ' ')
        );
    }
    public function test_that_list_with_duplicate_balances_and_two_gaps_can_be_sorted(): void
    {
        $sortable = $this->getTransactionsWithDuplicateBalancesAndTwoGaps();
        $sorted = Transaction::sort($sortable);
        $this->assertEquals(
            $this->joinTransactions($sortable),
            $sorted->implode([__CLASS__, 'transaction_test_output'], ' ')
        );
    }

    public function test_that_list_with_duplicate_balance_and_two_gaps_can_be_merged(): void
    {
        $trans = $this->getTransactionsWithDuplicateBalancesAndTwoGaps();
        $merged = $this->splitAndMerge($trans);

        $this->assertEquals(
            $this->joinTransactions($merged),
            $merged->implode([__CLASS__, 'transaction_test_output'], ' ')
        );
    }

    public static function transaction_test_output(Transaction $t, int $key): string
    {
        return (string) (int) $t->text;
    }

    public function test_that_simple_periodizing_works()
    {
        $sorted = Transaction::sort($this->getTransactionsWithDuplicateBalances());
        $periods = Transaction::periodizeSortedTransactions($sorted);
        $this->assertEqualsCanonicalizing(
            $periods->toArray(),
            [
                '2021-01-01' => [
                    'balance' => 1000, // last balance of the date
                    'incomes' => 100, // sum of all incomes
                    'expenses' => 300, // sum of all expenses
                ],
                '2021-01-03' => [
                    'balance' => 900, // last balance of the date
                    'incomes' => 100, // sum of all incomes
                    'expenses' => 200, // sum of all expenses
                ],
                '2021-01-04' => [
                    'balance' => 800.5, // last balance of the date
                    'incomes' => 0, // sum of all incomes
                    'expenses' => 99.5, // sum of all expenses
                ],
            ]
        );
    }
    public function test_that_periodizing_works_by_month()
    {
        $sorted = Transaction::sort($this->getTransactionsWithDuplicateBalances());
        $periods = Transaction::periodizeSortedTransactions($sorted, 'month');
        $this->assertEqualsCanonicalizing(
            $periods->toArray(),
            [
                '2021-01' => [
                    'balance' => 800.5, // last balance of the date
                    'incomes' => 200, // sum of all incomes
                    'expenses' => 599.5, // sum of all expenses
                ],
            ]
        );
    }

    private function getSortableTransactions(): Collection
    {
        $res = collect([
            ['value_date' => '2021-01-01 00:00:00', 'text' => '1', 'amount' => -100, 'balance' => 1000], // 1100
            ['value_date' => '2021-01-01 00:00:00', 'text' => '2', 'amount' => -100, 'balance' => 900], // 1000
            ['value_date' => '2021-01-01 00:00:00', 'text' => '4', 'amount' => -100, 'balance' => 700], // 800
            ['value_date' => '2021-01-01 00:00:00', 'text' => '3', 'amount' => -100, 'balance' => 800], // 900
            ['value_date' => '2021-01-01 00:00:00', 'text' => '0', 'amount' => -100, 'balance' => 1100], // 1200
            ['value_date' => '2021-01-01 00:00:00', 'text' => '5', 'amount' => -100, 'balance' => 600], // 700
            ['value_date' => '2021-01-01 00:00:00', 'text' => '6', 'amount' => -100, 'balance' => 500], // 600
        ]);
        return $res->map(fn ($t) => $this->makeTransaction($t));
    }

    private function getAmbigousTransactions(): Collection
    {
        $res = collect([
            ['value_date' => '2021-01-01 00:00:00', 'text' => '3', 'amount' => 100, 'balance' => 1200], // 1100
            ['value_date' => '2021-01-01 00:00:00', 'text' => '1', 'amount' => 100, 'balance' => 1200], // 1100
            ['value_date' => '2021-01-01 00:00:00', 'text' => '2', 'amount' => -100, 'balance' => 1100], // 1200
            ['value_date' => '2021-01-01 00:00:00', 'text' => '0', 'amount' => -100, 'balance' => 1100], // 1200
        ]);
        return $res->map(fn ($t) => $this->makeTransaction($t));
    }

    private function getTransactionsThatMustBeSortedWithBackReference(): Collection
    {
        // without the '3', the order could go '0-1-2' or '1-2-0', but the 1200 (in '2') plus -200 = 1000 (amount and balance in '3') forces the order to be '0-1-2-3'
        $res = collect([
            ['value_date' => '2021-01-01 00:00:00', 'text' => '1 back-ref', 'amount' => 100, 'balance' => 1100], // 1000
            ['value_date' => '2021-01-01 00:00:00', 'text' => '2 back-ref', 'amount' => 100, 'balance' => 1200], // 1100
            ['value_date' => '2021-01-01 00:00:00', 'text' => '0 back-ref', 'amount' => -100, 'balance' => 1100], // 1200
            ['value_date' => '2021-01-02 00:00:00', 'text' => '3 back-ref', 'amount' => -200, 'balance' => 1000], // 1100
        ]);
        return $res->map(fn ($t) => $this->makeTransaction($t));
    }

    private function getTransactionsThatMustBeOrderedByAccountingDate(): Collection
    {
        $res = collect([
            ['value_date' => '2021-01-03 00:00:00', 'text' => '3 acc', 'amount' => 100, 'balance' => 1200], // 1100
            ['value_date' => '2021-01-03 00:00:00', 'accounting_date' => '2021-01-02 00:00:00', 'text' => '1 acc', 'amount' => 100, 'balance' => 1200], // 1100
            ['value_date' => '2021-01-03 00:00:00', 'accounting_date' => '2021-01-02 00:00:00', 'text' => '2 acc', 'amount' => -100, 'balance' => 1100], // 1200
            ['value_date' => '2021-01-03 00:00:00', 'accounting_date' => '2021-01-01 00:00:00', 'text' => '0 acc', 'amount' => -100, 'balance' => 1100], // 1200
        ]);
        return $res->map(fn ($t) => $this->makeTransaction($t));
    }

    private function getTransactionsWithDuplicateBalances(): Collection
    {
        $res = collect([
            ['value_date' => '2021-01-01 00:00:00', 'text' => '4', 'amount' => -50, 'balance' => 1000],
            ['value_date' => '2021-01-01 00:00:00', 'text' => '0', 'amount' => -100, 'balance' => 1100],
            ['value_date' => '2021-01-01 00:00:00', 'text' => '1', 'amount' => -100, 'balance' => 1000],
            ['value_date' => '2021-01-01 00:00:00', 'text' => '2', 'amount' => -50, 'balance' => 950],
            ['value_date' => '2021-01-01 00:00:00', 'text' => '3', 'amount' => 100, 'balance' => 1050],
            ['value_date' => '2021-01-03 00:00:00', 'text' => '6', 'amount' => -100, 'balance' => 800],
            ['value_date' => '2021-01-03 00:00:00', 'text' => '7', 'amount' => 100, 'balance' => 900],
            ['value_date' => '2021-01-03 00:00:00', 'text' => '5', 'amount' => -100, 'balance' => 900],
            ['value_date' => '2021-01-04 00:00:00', 'text' => '9', 'amount' => -0.5, 'balance' => 800.5],
            ['value_date' => '2021-01-04 00:00:00', 'text' => '8', 'amount' => -99, 'balance' => 801],
        ]);
        return $res->map(fn ($t) => $this->makeTransaction($t));
    }

    private function getTransactionsWithAGap(): Collection
    {
        $res = collect([
            ['value_date' => '2021-01-01 00:00:00', 'text' => '1', 'amount' => -100, 'balance' => 1000],
            ['value_date' => '2021-01-01 00:00:00', 'text' => '3', 'amount' => -100, 'balance' => 700],
            ['value_date' => '2021-01-01 00:00:00', 'text' => '2', 'amount' => -100, 'balance' => 900],
            ['value_date' => '2021-01-01 00:00:00', 'text' => '0', 'amount' => -100, 'balance' => 1100],
            ['value_date' => '2021-01-01 00:00:00', 'text' => '4', 'amount' => -100, 'balance' => 600],
            ['value_date' => '2021-01-01 00:00:00', 'text' => '5', 'amount' => -100, 'balance' => 500],
        ]);
        return $res->map(fn ($t) => $this->makeTransaction($t));
    }

    private function getTransactionsWithGapBetweenDates(): Collection
    {
        $res = collect([
            ['value_date' => '2021-01-01 00:00:00', 'text' => '2', 'amount' => -100, 'balance' => 900],
            ['value_date' => '2021-01-01 00:00:00', 'text' => '0', 'amount' => -100, 'balance' => 1100],
            ['value_date' => '2021-01-01 00:00:00', 'text' => '1', 'amount' => -100, 'balance' => 1000],
            ['value_date' => '2021-01-02 00:00:00', 'text' => '4', 'amount' => -100, 'balance' => 600],
            ['value_date' => '2021-01-02 00:00:00', 'text' => '3', 'amount' => -100, 'balance' => 700],
            ['value_date' => '2021-01-02 00:00:00', 'text' => '5', 'amount' => -100, 'balance' => 500],
        ]);
        return $res->map(fn ($t) => $this->makeTransaction($t));
    }

    private function getTransactionsWithDuplicateBalancesAndGap(): Collection
    {
        $res = collect([
            ['value_date' => '2021-01-01 00:00:00', 'text' => '1', 'amount' => -100, 'balance' => 1000],
            ['value_date' => '2021-01-01 00:00:00', 'text' => '0', 'amount' => -100, 'balance' => 1100],
            ['value_date' => '2021-01-01 00:00:00', 'text' => '2', 'amount' => -100, 'balance' => 900],
            ['value_date' => '2021-01-02 00:00:00', 'text' => '5', 'amount' => -100, 'balance' => 700],
            ['value_date' => '2021-01-02 00:00:00', 'text' => '3', 'amount' => -200, 'balance' => 700],
            ['value_date' => '2021-01-02 00:00:00', 'text' => '4', 'amount' => 100, 'balance' => 800],
            ['value_date' => '2021-01-03 00:00:00', 'text' => '7', 'amount' => -50, 'balance' => 700],
            ['value_date' => '2021-01-03 00:00:00', 'text' => '6', 'amount' => 100, 'balance' => 750],
            ['value_date' => '2021-01-04 00:00:00', 'text' => '8', 'amount' => -100, 'balance' => 600],
        ]);
        return $res->map(fn ($t) => $this->makeTransaction($t));
    }

    private function getTransactionsWithDuplicateBalancesAndTwoGaps(): Collection
    {
        $res = collect([
            ['value_date' => '2021-01-01 00:00:00', 'text' => '0 dupl & gaps', 'amount' => -100, 'balance' => 1100], // 1200
            ['value_date' => '2021-01-01 00:00:00', 'text' => '2 dupl & gaps', 'amount' => -100, 'balance' => 900], // 1000
            ['value_date' => '2021-01-01 00:00:00', 'text' => '1 dupl & gaps', 'amount' => -100, 'balance' => 1000], // 1100
            ['value_date' => '2021-01-01 00:00:00', 'text' => '5 dupl & gaps', 'amount' => -100, 'balance' => 700], // 800
            ['value_date' => '2021-01-01 00:00:00', 'text' => '3 dupl & gaps', 'amount' => -200, 'balance' => 700], // 900
            ['value_date' => '2021-01-01 00:00:00', 'text' => '6 dupl & gaps', 'amount' => -50, 'balance' => 600], // 650
            ['value_date' => '2021-01-01 00:00:00', 'text' => '8 dupl & gaps', 'amount' => -100, 'balance' => 450], // 550
            ['value_date' => '2021-01-01 00:00:00', 'text' => '4 dupl & gaps', 'amount' => 100, 'balance' => 800], // 700
            ['value_date' => '2021-01-01 00:00:00', 'text' => '7 dupl & gaps', 'amount' => -100, 'balance' => 550], // 650
        ]);
        return $res->map(fn ($t) => $this->makeTransaction($t));
    }

    private function makeTransaction(array $input): Transaction
    {
        if (!($input['account_id'] ?? null)) {
            $input['account_id'] = 5;
        }
        if (!($input['verification_nr'] ?? null)) {
            $input['verification_nr'] = 1;
        }
        if (!($input['batch_id'] ?? null)) {
            $input['batch_id'] = 1;
        }
        if (!($input['accounting_date'] ?? null)) {
            $input['accounting_date'] = $input['value_date'];
        }
        if (!($input['purchase_date'] ?? null)) {
            $input['purchase_date'] = $input['accounting_date'];
        }
        if (!($input['id'] ?? null)) {
            $input['id'] = rand(1, 10000);
        }
        return new Transaction($input);
    }

    private function joinTransactions(Collection $transactions): string
    {
        $arr = array_keys(
            array_fill(0, $transactions->count(), '')
        );
        return implode(' ', $arr);
    }

    private function splitAndMerge(Collection $transactions): Collection
    {
        $sorted = Transaction::sort($transactions);
        $half = ceil($sorted->count() / 2);
        $chunks = $sorted->chunk($half);
        $first = $chunks->first();
        $second = $chunks->last();
        return Transaction::mergeSortedLists($first, $second);
    }
}
