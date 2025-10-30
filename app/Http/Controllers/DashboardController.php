<?php

namespace App\Http\Controllers;

// use App\Models\Account;
use App\Services\TransactionQueryService;
use App\Services\TransactionCollectionStatsService;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use App\Livewire\Chart;
use Carbon\Carbon;
use App\Models\User;
use Illuminate\Support\Facades\URL;
use App\Services\DatePaginator;

class DashboardController extends Controller
{

    private bool $displayBalanceInChart = true;

    private Collection $allFoundTransactions;


    public function __construct(protected TransactionQueryService $transactionQueryService)
    {
        $this->transactionQueryService->init(request()->all());
        $this->displayBalanceInChart = $this->shouldDisplayBalanceInChart(request()->all());
    }


    public function index(Request $request)
    {
        $mainQuery = $this->transactionQueryService->allTransactionsQuery($request->all());

        $this->allFoundTransactions = $mainQuery->get();

        $statsModule = new TransactionCollectionStatsService($this->allFoundTransactions);

        $stats = [
            'incomes' => [
                'total' => Transaction::formatAmount($statsModule->onlyIncomes()->total()),
                'avg' => Transaction::formatAmount($statsModule->onlyIncomes()->average()),
                'count' => $statsModule->onlyIncomes()->count(),
            ],
            'expenses' => [
                'total' => Transaction::formatAmount($statsModule->onlyExpenses()->total()),
                'avg' => Transaction::formatAmount($statsModule->onlyExpenses()->average()),
                'count' => $statsModule->onlyExpenses()->count(),
            ]
        ];

        // $transactions = $mainQuery->paginate($this->transactionQueryService->perPage)->withQueryString();
        if ($this->transactionQueryService->dateQuery) {

            $transactions = (new DatePaginator(
                $this->allFoundTransactions,
                1000,
                2,
                request('date'),
                [
                    'dateType' => $this->transactionQueryService->timeUnit,
                    'firstDate' => $this->transactionQueryService->dateForFirstTransaction(),
                ]
            ))->withQueryString();
        } else {
            $transactions = $mainQuery->paginate(25)->withQueryString();
        }

        $table_rows = [];
        foreach ($transactions as $i => $transaction) {
            $table_rows[] = $transaction->toTableRow();
        }
        foreach ($this->allFoundTransactions as $i => $transaction) {
            $prev_transaction_balance = $transaction->balance - $transaction->amount;
            $t[] = $prev_transaction_balance;
        }
        $table = [
            'rows' => $table_rows,
            'headings' => $this->transactionQueryService->getTableHeadings(),
            'attributes' => [
                'class' => 'transactions'
            ]
        ];

        // $myExpenses = $this->getExpensesForUser(auth()->user());
        // $myExpenses = $this->getExpensesForUser(User::find(2));
        $myExpenses = $this->transactionQueryService->getExpensesForUser(
            request('expenses-for-user') ? User::find(request('expenses-for-user')) : auth()->user()
        );

        return view('dashboard', [
            'transactions' => $transactions,
            'pagination' => $transactions->links('pagination.pagination'),
            'table' => $table,
            'stats' => $stats,
            'myExpenses' => $myExpenses,
            'chartData' => $this->getChartData(),
            'pageTitle' => $this->transactionQueryService->humanDate
        ]);
    }

    private function shouldDisplayBalanceInChart(array $params): bool
    {
        foreach (['expenses-for-user', 'search'] as $falseReturn) {
            if ($params[$falseReturn] ?? '') {
                return false;
            }
        }
        return true;
    }

    // public static function getDateComponentFormat($dateString): ?string
    // {
    //     // Try parsing the date string
    //     $date = Carbon::parse($dateString);

    //     // Check if it's a valid date
    //     if ($date->isValid()) {
    //         // Check the length of the string to determine the format
    //         return match (strlen($dateString)) {
    //             4 => 'year',
    //             7 => 'month',
    //             1 => 'day',
    //             default => null
    //         };
    //     }
    //     return null;
    // }
    private function getChartData()
    {
        $periodizationBase = Transaction::getPeriodizationBase($this->allFoundTransactions);
        $byAccount = Transaction::periodizeSortedTransactions(
            $this->allFoundTransactions->sortBy('value_date'),
            $periodizationBase
        );
        $datasets = [];
        $accountCount = $byAccount->count();
        $i = 0;

        $blueDark = new \App\Services\Color('#00a7ef');
        $blueLight = new \App\Services\Color('#a6edfe');
        $redDark = new \App\Services\Color('#f20200');
        $redLight = new \App\Services\Color('#fc8984');
        $green = new \App\Services\Color('#a7e6a3');

        foreach ($byAccount as $accountId => $accountsPeriods) {
            $account = \App\Models\Account::find($accountId);
            $accountString = $account->name . ' (' . $account->owner->name . ')';

            $lvl = $accountCount === 1 ? 100 : (($i / ($accountCount - 1))) * 100;
            // output a div with background color
            // echo '<div style="background-color: #' . $redDark->mix($redLight, $lvl) . ';width:100px;height:100px;">' . $accountString . '</div>';
            // dump($redDark->mix($redLight, $lvl));
            $datasets[] = Chart::makeDataset([
                'label' => [$accountString, 'Utgifter'],
                'data' => $accountsPeriods->map(fn ($t) => $t['expenses'])->toArray(),
                'backgroundColor' => '#' . $redLight->mix($redDark, $lvl),
                'type' => 'bar',
                'x' => 'y',
                'tooltips' => [
                    'mode' => 'nearest',
                    // 'intersect' => false
                ],
                // 'borderWidth' => 2
            ]);
            $datasets[] = Chart::makeDataset([
                'label' => 'Inkomster',
                'data' => $accountsPeriods->map(fn ($t) => $t['incomes'])->toArray(),
                'backgroundColor' => '#' . $blueLight->mix($blueDark, $lvl),
                'type' => 'bar',
                // 'borderWidth' => 2
            ]);
            if ($this->displayBalanceInChart) {
                $datasets[] = Chart::makeDataset([
                    'label' => 'Saldo',
                    'data' => $accountsPeriods->map(fn ($t) => $t['balance'])->toArray(),
                    'backgroundColor' => $green->__toString(),
                    'type' => 'line',
                    'fillColor' => 'gradient'
                ]);
            }
            $i++;
        }
        // $tooltips = $byPeriod->map(fn ($t) => $t['transactions'])->toArray();
        return [
            'data' => [
                'datasets' => $datasets,
            ],
            'options' => [
                'scales' => [
                    'x' => [
                        'stacked' => true,
                    ],
                    'y' => [
                        'stacked' => true,
                    ]
                ],
            ],
        ];
    }
}
