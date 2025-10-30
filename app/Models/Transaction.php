<?php

namespace App\Models;

use App\Services\TransactionOrderingListService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Carbon\Carbon;
use App\Http\Resources\HtmlAttributes;

class Transaction extends Model
{
    use HasFactory, CachedGetters;

    public $timestamps = false;

    protected $fillable = [
        'account_id',
        'accounting_date',
        'value_date',
        'text',
        'amount',
        'balance',
        'uploaded_by_id',
        'verification_nr',
        'batch_id',
        'purchase_date'
    ];

    protected $relationshipsOverwriteOnSave = [];
    protected $relationshipsToSave = [];

    // protected $casts = [
    //     'value_date'  => 'date:Ymd',
    //     'accounting_date' => 'date:Ymd',
    // ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, foreignKey: 'account_id');
    }

    public function uploaded_by(): BelongsTo
    {
        return $this->belongsTo(User::class, foreignKey: 'uploaded_by_id');
    }

    public function accountOwner(): HasOne
    {
        return $this->account->owner();
    }

    protected function printDateIfNotEquals(string $dateToPrint, string $comparison): string
    {
        $dateToPrint = Carbon::parse($dateToPrint)->format('y-m-d');
        $comparison = Carbon::parse($comparison)->format('y-m-d');
        if ($dateToPrint === $comparison) {
            return '';
        }
        return $dateToPrint;
    }


    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function expensesByDebtor(): Collection
    {
        $groupedByDebtor = $this->expenses->groupBy('debtor_group_id');
        $groupedByDebtor = collect();
        foreach ($this->expenses as $expense) {
            // $group = Group::findCached($expense->debtor_group_id);
            $debtorType = $expense->debtor_group_id ? 'groups' : 'users';
            $debtorId = $expense->debtor_group_id ?: $expense->debtor_user_id;
            $debtorsOfType = $groupedByDebtor->get($debtorType, collect());
            $debtor = $debtorsOfType->get($debtorId, collect());
            $debtor->put('id', $debtorId);
            if ($debtorType === 'groups') {
                // $debtor->put('group', $group);
                $userAmounts = $debtor->get('userAmounts', collect());
                $userAmounts->push(collect([
                    'id' => $expense->debtor_user_id,
                    'amount' => $expense->amount
                ]));
                $debtor->put('userAmounts', $userAmounts);
                $amount = $debtor->get('amount', 0);
                $amount += $expense->amount;
                $debtor->put('amount', $amount);
            } else {
                $debtor->put('amount', $expense->amount);
            }
            $debtorsOfType->put($debtorId, $debtor);
            $groupedByDebtor->put($debtorType, $debtorsOfType);
        }
        return $groupedByDebtor;
    }

    public function previousTransactionsBalance(): float
    {
        return round($this->balance - $this->amount, 2);
    }

    public static function getImportableFields(): array
    {
        $fields = self::getFields()
            ->filter(fn ($item) => $item['isImportable'])
            ->toArray();
        return $fields;
    }

    public static function getFields(): Collection
    {
        return collect([
            'purchase_date' => [
                'name' => 'Köpdatum',
                'isImportable' => true,
                'isMandatory' => false,
                'alternateNames' => ['Transaktionsdag']
            ],
            'value_date' => [
                'name' => 'Valutadatum',
                'isImportable' => true,
                'isMandatory' => true,
                'alternateNames' => ['Valutadag']
            ],
            'accounting_date' => [
                'name' => 'Bokförd',
                'isImportable' => true,
                'isMandatory' => true,
                'alternateNames' => ['Bokföringsdag']
            ],
            'text' => [
                'name' => 'Text',
                'isImportable' => true,
                'isMandatory' => true,
                'alternateNames' => ['Beskrivning']
            ],
            'verification_nr' => [
                'name' => 'Vernr',
                'isImportable' => true,
                'isMandatory' => false,
            ],
            'account' => [
                'name' => 'Konto',
                'isImportable' => false,
                'isMandatory' => true,
            ],
            'accountOwner' => [
                'name' => 'Ägare',
                'isImportable' => false,
                'isMandatory' => true,
            ],
            'uploaded_by' => [
                'name' => 'Uppladdad av',
                'isImportable' => false,
                'isMandatory' => false,
            ],
            'balance' => [
                'name' => 'Saldo',
                'isImportable' => true,
                'isMandatory' => true,
                'alternateNames' => ['Bokfört Saldo']
            ],
            'amount' => [
                'name' => 'Belopp',
                'isImportable' => true,
                'isMandatory' => true,
            ],
        ]);
    }

    public static function getAlternateFieldNames(): Collection
    {
        $byNames = collect();
        Transaction::getFields()->each(
            function ($field, $dbKey) use (&$byNames) {
                $byNames->put(strtolower($field['name']), $dbKey);
                foreach (($field['alternateNames'] ?? []) as $altName) {
                    $byNames->put(strtolower($altName), $dbKey);
                }
            }
        );
        return $byNames;
    }

    public static function makeFromImport(
        array $data
    ): Transaction {
        $transaction = new Transaction();

        $transaction->importAccountingDate($data)
            ->importPurchaseDate($data)
            ->importValueDate($data)
            ->importAccountId($data)
            ->importText($data)
            ->importAmount($data)
            ->importBalance($data)
            ->importUploadedById($data)
            ->importVerificationNr($data)
            ->importBatchId($data);

        return $transaction;
    }

    private function importAccountingDate(array $data): self
    {
        $this->accounting_date = $data['accounting_date'];
        return $this;
    }
    private function importAccountId(array $data): self
    {
        $this->account_id = $data['account_id'];
        return $this;
    }

    private function importUploadedById(array $data): self
    {
        $this->uploaded_by_id = auth()->user()->id;
        return $this;
    }
    private function importBatchId(array $data): self
    {
        $this->batch_id = $data['batch_id'];
        return $this;
    }
    private function importPurchaseDate(array $data): self
    {
        if ($data['purchase_date'] ?? false) {
            $this->purchase_date = $data['purchase_date'];
            return $this;
        }
        // if the purchase date is not in the text, use the value date:
        preg_match('/\/(\d{2,4}-\d{2}-\d{2})$/', $data['text'], $matches);
        $purchaseDate = $matches[1] ?? $data['value_date'];
        $this->purchase_date = (strlen($purchaseDate) === 8) ?
            '20' . $purchaseDate :
            $purchaseDate;
        return $this;
    }
    private function importValueDate(array $data): self
    {
        $this->value_date = $data['value_date'];
        return $this;
    }
    private function importText(array $data): self
    {
        // in SEB exports, the date is sometimes included in the text
        $this->text = preg_replace('/\/(\d{2,4}-\d{2}-\d{2})$/', '', $data['text']);
        return $this;
    }
    private function importAmount(array $data): self
    {
        $this->amount = self::parseNumber($data['amount']);
        return $this;
    }
    private function importBalance(array $data): self
    {
        $this->balance = self::parseNumber($data['balance']);
        return $this;
    }
    private function importVerificationNr(array $data): self
    {
        $this->verification_nr = (int) ($data['verification_nr'] ?? 0);
        return $this;
    }
    private static function parseNumber(string $number): float
    {
        $number = str_replace(',', '', $number);
        return (float) $number;
    }

    public function isMine(): bool
    {
        return $this->account->owner_id === auth()->user()->id;
    }

    public function toTableRow(?callable $extraRowsCallback = null): array
    {
        $dates = array_filter([
            Carbon::parse($this->purchase_date)->format('Y-m-d'),
            $this->printDateIfNotEquals($this->value_date, $this->purchase_date),
            $this->printDateIfNotEquals($this->accounting_date, $this->value_date),
        ]);
        $datestring = array_shift($dates) . (count($dates) ?
            ' <small class="td-meta">' . implode('/', $dates) . '</small>' :
            '');
        $text = $this->notes ?
            '<strong>' . $this->notes . '</strong> <small class="td-meta">' . $this->makeEditModalLink($this->text) . '</small>' :
            $this->makeEditModalLink($this->text);

        $rowAttr = HtmlAttributes::make([
            'class' => $this->amount > 0 ? 'text-success income' : 'expense'
        ]);
        $rowAttr->setIf(!$this->isMine(), 'class', 'row-muted');

        $row = [
            'attributes' => $rowAttr->get_string(),
            'columns' => [
                'purchase_date' => $datestring,
                'account' => $this->account->name . ' (' . $this->accountOwner->name . ')',
                'text' => $text,
                'verification_nr' => $this->verification_nr ?: '',
                'amount' => $this->formatAmount($this->amount) .
                    '<div class="td-meta">' . $this->expensePills() . '</div>',
                'balance' => $this->formatAmount($this->balance),
            ]
        ];
        if ($extraRowsCallback) {
            $extraRows = call_user_func($extraRowsCallback, $this);
            $row['columns'] = array_merge($row['columns'], $extraRows);
        }
        return $row;
    }

    private function expensePills(): string
    {
        $expenses = $this->expensesByDebtor();
        $res = '';
        foreach ($expenses as $debtorType => $debtors) {
            foreach ($debtors as $debtor) {
                $amount = $debtor->get('amount') == $this->amount ?
                    '' :
                    ': ' . $this->formatAmount($debtor->get('amount'));
                $text = Expense::getDebtorName($debtorType, $debtor->get('id')) . $amount;
                $res .= self::expenseDebtorPill($text, $debtorType, $debtor->get('id'));
            }
        }
        return $res;
    }

    public static function expenseDebtorPill(
        string $text,
        string $debtorType,
        ?string $debtorId = null
    ): string {
        $bg = $debtorType === 'groups' ? 'bg-danger' : 'bg-warning';
        if ($debtorId) {
            $params = [
                ...request()->except(['page']),
                'debtor-type' => $debtorType,
                'debtor-id' => $debtorId
            ];
        } else {
            $params = request()->except(['debtor-type', 'debtor-id', 'page']);
        }
        $url = route('dashboard', $params);
        return "<a href=\"{$url}\" class=\"badge {$bg} rounded-pill ms-1\">{$text}</a>";
    }

    public function makeEditModalLink($text)
    {
        $args = htmlspecialchars(json_encode(['id' => $this->id]));
        return "<a href=\"#\" data-action=\"open-modal\" data-controller=\"EditTransactionController@index\" data-params=\"{$args}\" data-form-action=\"transactions/{$this->id}\">{$text}</a>";
    }

    public static function getPeriodizationBase(Collection $transactions): string
    {
        if ($transactions->isEmpty()) {
            return 'month';
        }
        // set periodization time to month if the difference in months is greater than 3
        return Carbon::parse($transactions->first()->month())
            ->diffInMonths(Carbon::parse($transactions->last()->month())) > 3 ? 'month' : 'date';
    }

    public static function periodizeSortedTransactions(Collection $transactions, ?string $period = null): Collection
    {
        if ($transactions->isEmpty()) {
            return collect();
        }
        if (!$period || !in_array($period, ['date', 'month'])) {
            $period = self::getPeriodizationBase($transactions);
        }
        $periods = $transactions->groupBy('account_id')->map(
            function ($byAccount) use ($period) {
                return $byAccount->groupBy(fn ($t) => $t->{$period}());
            }
        );
        return $periods->map(
            function ($period) {
                return $period->map(
                    function ($byAccount) {
                        $byType = $byAccount->groupBy(
                            fn ($t) => $t->amount > 0 ? 'incomes' : 'expenses'
                        );
                        return [
                            'balance' => $byAccount->last()->balance, // last balance of the date
                            'incomes' => $byType->get('incomes', collect())->sum('amount'), // sum of all incomes
                            'expenses' => $byType->get('expenses', collect())->sum('amount'), // sum of all expenses
                            // 'expenses' => $byType->get('expenses', collect())->sum('amount') * -1, // sum of all expenses
                            // 'transactions' => $period
                            //     ->sortBy('amount', SORT_NUMERIC)
                            //     ->values()
                            //     ->map(
                            //         fn ($t, $i) => Str::padRight($i + 1 . '.', 4) . Str::padRight($t->text, 40) . Str::padLeft(self::formatAmount($t->amount), 10)
                            //     )
                            //     ->toArray(),
                        ];
                    }
                );
            }
        );
    }

    public function getChartData(): array
    {
        return [$this->date() => $this->amount];
    }

    public static function formatAmount(float $amount): string
    {
        return number_format($amount, 2, ',', ' ');
    }

    public function formattedAmount(): string
    {
        return self::formatAmount($this->amount);
    }

    public function formattedBalance(): string
    {
        return self::formatAmount($this->balance);
    }

    public static function ordinalToSeconds(int $nr = 1): string
    {
        $time = Carbon::parse('00:00:00');
        return $time->addSeconds($nr)->format('H:i:s');
    }

    public function date(string $date_type = 'value'): string
    {
        $date_type = "{$date_type}_date";
        return substr($this->$date_type, 0, 10);
    }

    public function month(string $date_type = 'value'): string
    {
        $date_type = "{$date_type}_date";
        return substr($this->$date_type, 0, 7);
    }

    public function isOfDate(string $date_type, string $date): bool
    {
        return $this->date($date_type) === $date;
    }

    /**
     * Check if the transaction is of a later date than another transaction.
     * Ignores time order, so 2011-01-01 00:00:01 is not considered later than 2011-01-01 00:00:00.
     *
     * @param Transaction $transaction
     * @return boolean
     */
    public function isOfLaterDateThan(Transaction $transaction): bool
    {
        return Carbon::parse($this->date())->diffInDays(Carbon::parse($transaction->date()), false) < 0;
    }

    public function setOrderWithinDate(string $date_type, int $order): void
    {
        $date_prop = "{$date_type}_date";
        $this->$date_prop = $this->date($date_type) . ' ' . self::ordinalToSeconds($order);
    }

    public static function saveOrder(Collection $transactions): void
    {
        $sorted = self::sort($transactions);
        // $sorted = $transactions;

        $prev = [
            'purchase' => [
                'date' => '0000-01-01',
                'order' => 0
            ]
        ];
        $prev['value'] = $prev['accounting'] = $prev['purchase'];
        foreach ($sorted as $i => $transaction) {
            foreach ($prev as $key => $value) {
                if ($transaction->isOfDate($key, $prev[$key]['date'])) {
                    $prev[$key]['order']++;
                } else {
                    $prev[$key]['order'] = 0;
                }
                $transaction->setOrderWithinDate($key, $prev[$key]['order']);
                $prev[$key]['date'] = $transaction->date($key);
            }
        };

        $sorted->each(fn ($t) => $t->save());
    }

    public static function sort(Collection $transactions): Collection
    {
        $transactions = collect($transactions)->sortBy([
            ['value_date'],
            ['accounting_date'],
        ]);

        $by_value_date = $transactions->groupBy(fn ($t) => $t->date());

        $prev_balance = null;

        $res = collect();

        // todo: make look-back solution for when one iteration can go back
        // and select another order if the first one has a balance gap
        // $backRef = collect();

        foreach ($by_value_date as $value_date => $value_date_group) {
            $by_accounting_date = $value_date_group->groupBy(fn ($t) => $t->date('accounting'))->sortKeys();
            foreach ($by_accounting_date as $accounting_date => $group) {
                $possibleOrders = TransactionOrderingListService::makeValidOrders($group, $prev_balance);
                $selected = $possibleOrders->shift();
                $hasBalGap = $selected->hasBalanceGapFromPrevious(0);
                // if ($hasBalGap) {
                //     dump('this list ' . TransactionOrderingListService::print($transactions));
                //     // dump('for ' . TransactionOrderingListService::print($selected->getSortedTransactions()));
                //     // dump($backRef->last()->map(fn ($o) => $o->getSortedTransactions()->toArray())->toArray());
                //     // dd($backRef->last());
                // } else {
                //     dump('not this ' . TransactionOrderingListService::print($transactions));
                // }
                // if ($possibleOrders->isEmpty()) {
                //     if (!$backRef->isEmpty()) {
                //     }
                //     $backRef = collect();
                // } else {
                //     $backRef->push($possibleOrders);
                // }
                $res->push($selected->getSortedTransactions());
            }
        }
        // dump($backRef);
        return $res->flatten(1);
    }

    public static function sortByBalance(Collection $transactions, ?float $prev_balance = null)
    {
        return TransactionOrderingListService::makeValidOrders($transactions, $prev_balance);
    }

    /**
     * Insert a transaction in the correct position in a collection of transactions.
     *
     * @param Transaction $transaction  The transaction to insert.
     * @param Collection $transactions  The collection of transactions to insert into,
     *                                  must be sorted by value_date before calling this method.
     * @return boolean                  True if found the exact position, false if not.
     */
    public static function insertTransactionInOrder(
        Transaction $transaction,
        Collection $transactions
    ): Collection {

        $transactions = collect($transactions);
        $compare_date = Carbon::parse($transaction->value_date);
        // find the first transaction with a value_date that is earlier than the current transaction
        $i = (int) $transactions->search(
            fn (Transaction $t) => Carbon::parse($t->value_date)->diffInDays($compare_date, false) < 0
        );
        while ($i && ($current = $transactions->get($i))) {
            if ((string) $transaction->previousTransactionsBalance() === (string) $current->balance) {
                $transactions->splice($i + 1, 0, [$transaction]);
                return $transactions;
            } else {
                $i++;
            }
        }
        $i = $transactions->search(
            fn (Transaction $t) => Carbon::parse($t->value_date)->diffInDays($compare_date, false) > 0
        );
        $transactions->splice($i, 0, [$transaction]);
        return $transactions;
    }

    public static function mergeSortedLists(Collection $list_1, Collection $list_2): Collection
    {
        if (!$list_2->first()) {
            return $list_1;
        }
        if ($list_1->first()?->isOfLaterDateThan($list_2->first())) {
            // swap the lists
            $tmp = $list_1;
            $list_1 = $list_2;
            $list_2 = $tmp;
            unset($tmp);
        }
        // now $list_1 and $list_2 are sorted by first transactions value_date
        $last_in_1 = $list_1->last();
        $first_in_2 = $list_2->first();

        $res = $list_1->concat($list_2);
        if ($first_in_2->isOfLaterDateThan($last_in_1)) {
            return $res;
        }

        return self::sort($res);
    }

    /**
     * split a string into separate words and add where clauses to
     * the 'notes' and 'text' fields to a query
     *
     * @param object $query
     * @param string $search
     * @return object
     */
    public static function addSearchStringToQuery(Builder $query, string $search): object
    {
        $words = array_filter(
            \App\Services\LanguageService::extractWords($search),
            fn ($word) => strlen($word) > 1
        );
        $query->where(function ($subQuery) use ($words) {
            $word = array_shift($words);
            // $subQuery->whereRaw("LOWER(text) REGEXP '{$word}'");
            $subQuery->where('text', 'LIKE', '%' . $word . '%');
            $subQuery->orWhere('notes', 'LIKE', '%' . $word . '%');
            while ($word = array_shift($words)) {
                // $subQuery->orWhereRaw("LOWER(text) REGEXP '{$word}'");
                $subQuery->orWhere('text', 'LIKE', '%' . $word . '%');
                $subQuery->orWhere('notes', 'LIKE', '%' . $word . '%');
            }
        });
        return $query;
    }

    public function similarTransactions(?string $order = 'levenshtein'): Collection
    {
        $query = self::where('id', '!=', $this->id);
        if (is_numeric($this->text)) {
            // $query = self::whereRaw('concat("", text * 1) = text');
            $query->where('text', $this->text);
        } else {
            $query = self::addSearchStringToQuery($query, $this->text . ' ' . ($this->notes ?? ''));
        }

        return $query->get()->sortBy(function (Transaction $transaction) {
            return levenshtein($transaction->text, $this->text);
        });
    }

    public function doOverwriteRelationships(string $relationshipName): bool
    {
        return $this->relationshipsOverwriteOnSave[$relationshipName] ?? false;
    }

    public function getRelationshipsToSave(): array
    {
        return $this->relationshipsToSave;
    }


    public function prepareRelationships(): void
    {
        if (
            !empty($this->relationshipsToSave['expenses'] ?? []) &&
            !$this->doOverwriteRelationships('expenses')
        ) {
            // before saving expenses, remove the ones that already exists (based on debitor)
            // if the expense-to-be-saved has other info (text field, amount field) than
            // the already existing expense, it will be discarded
            $expensesToSave = collect($this->relationshipsToSave['expenses']);
            $expensesToSave = $expensesToSave->reject(
                function ($expense) {
                    return $this->expenses->contains(
                        fn ($existingExpense) => $expense->hasSameDebitorAs($existingExpense)
                    );
                }
            );
            $this->relationshipsToSave['expenses'] = $expensesToSave->all();
        }
    }

    public function canUpdateRelationships(): bool
    {
        if (!empty($this->relationshipsToSave['expenses'] ?? [])) {
            $expensesToSave = collect($this->relationshipsToSave['expenses']);
            $adding = $expensesToSave->sum('amount');
            $existing = $this->doOverwriteRelationships('expenses') ?
                0 :
                $this->expenses->filter(
                    fn ($expense) => $expense->isSameDebitorAs()
                )->sum('amount');
            $sum = $adding + $existing;
            if (
                abs($sum) > abs($this->amount) ||
                self::getSign($sum) !== self::getSign($this->amount)
            ) {
                return false;
            }
        }
        return true;
    }

    public function clearRelationshipsToSave(): void
    {
        $this->relationshipsToSave = [];
        $this->relationshipsOverwriteOnSave = [];
    }

    public static function getSign($n)
    {
        return ($n > 0) - ($n < 0);
    }

    /**
     *
     *
     * @override
     * @param array $attributes
     * @return void
     */
    public function fill(array $attributes)
    {
        // Extract relationships from the attributes and set them separately
        foreach ($attributes['relationships'] ?? [] as $relationshipName => $relationshipData) {
            $this->relationshipsToSave[$relationshipName] = [];
            $modelName = 'App\\Models\\' . Str::studly(Str::singular($relationshipName));
            foreach ($relationshipData as $modelData) {
                $this->relationshipsToSave[$relationshipName][] = new $modelName($modelData);
            }
        }
        // dump($this->relationshipsToSave);
        foreach ($attributes['relationshipsOverwrite'] ?? [] as $relationshipName => $doOverwrite) {
            $this->relationshipsOverwriteOnSave[$relationshipName] = $doOverwrite;
        }

        // Fill other attributes
        parent::fill($attributes);
    }
}
