<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\Transaction;
use App\Services\TransactionQueryService;

class EditTransactionController extends Controller
{
    public function __construct(protected TransactionQueryService $transactionQueryService)
    {
        $this->transactionQueryService = $transactionQueryService;
        $this->transactionQueryService->init(request()->all());
    }
    public function index(int|array $id = null)
    {
        $transaction = Transaction::with('expenses')->find($id);
        // $expenseCreditors = auth('api')->user()?->getContacts() ?? [];

        return view('edit-transactions', [
            'id' => $id,
            'transaction' => $transaction,
            'expenses' => $transaction->expensesByDebtor(),
            'expenseDebtors' => auth()->user()?->getContacts() ?? [],
            'similarTransactions' => [
                'rows' => $transaction->similarTransactions()
                    ->map(
                        fn ($t) => $t->toTableRow([$this, 'addCheckboxColumn'])
                    )->toArray(),
                'headings' => array_merge(
                    $this->transactionQueryService->getTableHeadings(),
                    [
                        'cb' => '<input class="eko-pretty-cb" type="checkbox" id="toggleAllSimilarTransactions"><label for="toggleAllSimilarTransactions"></label>'
                    ]
                ),
                'attributes' => [
                    'class' => 'transactions'
                ]
            ]

        ]);
    }

    public static function addCheckboxColumn(Transaction $transaction): array
    {
        return [
            'cb' => '<input id="toggle-similar-' . $transaction->id . '" class="eko-pretty-cb" type="checkbox" name="similarTransactions[]" value="' . $transaction->id . '" /><label for="toggle-similar-' . $transaction->id . '"></label>'
        ];
    }

    public function getModalTitle(int|array $id = null): string
    {
        $transaction = Transaction::find($id);
        return "<small>Redigera transaktion:</small><br/>
        <strong>{$transaction->text}</strong><br/>
        <small>{$transaction->date()}, SEK {$transaction->formattedAmount()}</small>";
    }

    public function getModalFooter(int|array $id = null): string
    {
        return '<button type="button" class="btn btn-secondary" data-dismiss="modal">Stäng</button>
                <input type="submit" class="btn btn-primary" id="saveTransaction" value="Spara">';
    }

    public function store(Transaction $transaction)
    {

        if (request()->has('notes')) {
            $transaction->notes = request()->notes;
        }
        $similarTransactionIds = request()->has('overwriteSimilar') ?
            (request()->similarTransactions ?? []) :
            [];
        $selectedSimilarTransactions = Transaction::findCached($similarTransactionIds);

        $expenses = [];
        if (request()->has('debtors')) {
            $groupIds = [];
            foreach (request()->debtors as $debtorTypeId) {
                [$debtorType, $id] = explode('-', $debtorTypeId);
                $id = $debtorType === 'group' ? $id : null;
                if ($id) {
                    $groupIds[] = $id;
                }
            }
            if ($groupIds) {
                $groups = Group::find($groupIds)->keyBy('id');
            }

            foreach (request()->debtors as $debtorTypeId) {
                [$debtorType, $id] = explode('-', $debtorTypeId);
                $totalAmount = (float) request()->amount[$debtorTypeId] ?? $transaction->amount;
                if ($totalAmount == 0) {
                    $totalAmount = $transaction->amount;
                }
                $transactionAmountRatio = $totalAmount / $transaction->amount;
                if ($debtorType === 'group') {
                    $group = $groups->get($id);
                    $users = $group->users->keyBy('id');
                    foreach ($users as $user) {
                        $sharedAmount = $totalAmount * ($user->pivot->share) ?? 1;
                        $expenses[] = [
                            // 'transaction_id' => $transaction->id,
                            'debtor_group_id' => $id,
                            'debtor_user_id' => $user->id,
                            'creditor_user_id' => $transaction->accountOwner->id,
                            'amount' => $sharedAmount,
                            'transaction_amount_ratio' => $transactionAmountRatio,
                            'debtor_user_ratio' => $user->pivot->share ?? 1,
                        ];
                    }
                } else {
                    $expenses[] = [
                        // 'transaction_id' => $transaction->id,
                        'debtor_group_id' => null,
                        'debtor_user_id' => (int) $id,
                        'creditor_user_id' => $transaction->accountOwner->id,
                        'amount' => $totalAmount,
                        'transaction_amount_ratio' => $transactionAmountRatio,
                        'debtor_user_ratio' => 1,
                    ];
                }
            }
        }
        $transaction->fill(
            [
                'notes' => request()->notes ?? null,
                'relationships' => [
                    'expenses' => $expenses
                ],
                'relationshipsOverwrite' => [
                    'expenses' => true
                ],
            ]
        );
        $errors = [];
        try {
            $transaction->save();
        } catch (\Throwable $th) {
            $errors[] = $transaction->id . ' (' . $transaction->text . ', ' . $transaction->date() . ') ' . $th->getMessage();
        }

        foreach ($selectedSimilarTransactions as $transaction) {
            $data = [];
            if ((request()->overwriteSimilar['notes'] ?? '') === 'on') {
                $data['notes'] = request()->notes ?? null;
            }
            if ((request()->overwriteSimilar['expenses'] ?? '') === 'on') {
                foreach ($expenses as $i => $expense) {
                    $expense['amount'] = $transaction->amount * $expense['transaction_amount_ratio'] * $expense['debtor_user_ratio'];
                    $expenses[$i] = $expense;
                }
                // dump($transaction->amount, $expenses);
                $data['relationships']['expenses'] = $expenses;
            }
            $data['relationshipsOverwrite']['expenses'] = (request()->overwriteSimilar['remove-expenses'] ?? '') === 'on';
            $transaction->fill($data);
            try {
                $transaction->save();
            } catch (\Throwable $th) {
                $errors[] = $transaction->id . ' (' . $transaction->text . ', ' . $transaction->date() . ') ' . $th->getMessage() . $th->getTraceAsString();
            }
        }

        if ($errors) {
            return redirect()
                ->back()
                ->withInput()
                ->with([
                    'open-modal' => [
                        'controller' => 'EditTransactionController@index',
                        'params' => ['id' => $transaction->id],
                        'formAction' => route('transactions.store', ['transaction' => $transaction->id]),
                        'referer' => url()->previous(),
                    ]
                ])
                ->withErrors(['Dessa transaktioner kunde inte uppdateras: '], ...$errors);
        }
        return redirect()->route('dashboard');
    }
}
