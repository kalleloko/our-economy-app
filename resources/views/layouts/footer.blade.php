<footer id="main-footer" class="footer shadow">
    <div class="container">
        @if ($myExpenses ?? null)
            <div class="row">
                <div class="col">
                    @include('partials.balance', ['expenses' => $myExpenses, 'big' => true])
                    {{ $myExpenses['usersString'] }}
                </div>
            </div>
        @endif
    </div>
</footer>
