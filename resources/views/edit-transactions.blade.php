<div class="container edit-transactions">
    <div class="row">
        <div class="col-12 form-floating mb-3 gx-1">
            <input
                type="text"
                id="notes"
                name="notes"
                value="{{ old('notes', $transaction->notes) }}"
                class="form-control"
                placeholder="Egna anteckningar..." />
            <label for="notes">Egna anteckningar</label>
        </div>
        <div class="col-12 mb-5">
            <input data-action="toggle-similar-transactions" type="checkbox" name="overwriteSimilar[notes]" id="overwrite-similar-notes">
            <label for="overwrite-similar-notes">Synka anteckningen med andra transaktioner...</label>
        </div>
        <div class="col-12 mb-1">
            <label for="debtor">
                {{ $transaction->amount < 0 ? 'Detta är en utgift som betalats åt...' : 'Detta är en intäkt som mottagits å...' }}
            </label>
            @include('partials.select-debtor', [
                'debtorId' => auth()->user()->id,
                'debtorType' => 'user',
                'isChecked' => $expenses->get('users')?->get(auth()->user()->id) ? true : false,
                'amount' => $expenses->get('users')?->get(auth()->user()->id)?->get('amount') ?? $transaction->amount,
                'transaction' => $transaction,
                'label' => 'Mig själv'
            ])
        </div>
        <div class="col-6 mb-0">
            @foreach ($expenseDebtors['groups'] as $group)
                @include('partials.select-debtor', [
                    'debtorId' => $group->id,
                    'debtorType' => 'group',
                    'isChecked' => $expenses->get('groups')?->get($group->id) ? true : false,
                    'amount' => $expenses->get('groups')?->get($group->id)?->get('amount') ??  $transaction->amount,
                    'transaction' => $transaction,
                    'label' => $group->name,
                    'afterLabel' => '<small>' .
                        $group->users->implode(
                            function($u) {
                                $share = round($u->pivot->share * 10000)/100;
                                return "{$u->name}: {$share}%";
                            },
                            ', '
                        ) .
                    '</small>'
                ])

            @endforeach
            <p>
                <small>
                    <a href="{{ route('groups.index') }}">Skapa en ny grupp</a>
                </small>
            </p>
        </div>
        <div class="col-6 mb-2">
            @foreach ($expenseDebtors['users'] as $user)
                @include('partials.select-debtor', [
                    'debtorId' => $user->id,
                    'debtorType' => 'user',
                    'isChecked' => $expenses->get('users')?->get($user->id) ? true : false,
                    'amount' => $expenses->get('users')?->get($user->id)?->get('amount') ??  $transaction->amount,
                    'transaction' => $transaction,
                    'label' => $user->name
                ])
            @endforeach
        </div>
        <div class="col-12 mb-3">
            <p>
                <small>
                    Om summan av alla delbelopp inte uppnår hela beloppet, kommer resterande belopp att tilldelas dig själv.
                </small>
            </p>
        </div>
        {{-- <div class="col-12 mb-0">
            <h5>Massredigering</h5>
        </div> --}}
        <div class="col-12 mb-0">
            <input
                type="checkbox"
                name="overwriteSimilar[expenses]"
                id="sync-similar-expenses"
                data-action="toggle-similar-transactions"
                data-bs-toggle="collapse"
                data-bs-target="#collapse-remove-empty"
                aria-expanded="false"
                aria-controls="collapse-remove-empty">
            <label for="sync-similar-expenses">Synka debitorerna med andra transaktioner...</label>
        </div>

        <div id="collapse-remove-empty" class="collapse row">
            <div class="col-6 mb-5">
                <input type="checkbox" name="overwriteSimilar[remove-expenses]" id="overwrite-similar-expenses">
                <label for="overwrite-similar-expenses">Ta bort befintliga debitorer som transaktionerna har</label>
            </div>
            <div class="col-6 mb-5">
                <p>
                    <small>
                        Om inte hela summan är debiterad, kommer de synkade transaktionerna att debiteras med motsvarande andel.<br/>Exempel: om totalbeloppet är 100 kr och 50 kr är debiterat, kommer de synkade transaktionerna att debiteras med 50% av <em>deras</em> värde.
                    </small>
                </p>
            </div>
        </div>

    </div>
    <div class="row similar-transactions-list d-none">
        <div class="col-12">
            <livewire:table class="mb-5" :data="$similarTransactions" />
        </div>
    </div>
</div>
