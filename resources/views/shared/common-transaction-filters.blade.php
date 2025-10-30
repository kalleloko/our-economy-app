<div class="row">
    <div class="col-md-12">
        @if (request()->has('debtor-type') && request()->has('debtor-id'))
            {!!
            App\Models\Transaction::expenseDebtorPill(
                '&times; ' . App\Models\Expense::getDebtorName(
                    request()->get('debtor-type'), request()->get('debtor-id')
                ),
                request()->get('debtor-type'))
            !!}
        @endif
    </div>
</div>
