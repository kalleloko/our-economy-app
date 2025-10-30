<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;
use App\Rules\ValidCsv;
use App\Livewire\Table;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use App\Models\UserMeta;

class UploadTransactionsController extends Controller
{

    public array $input_file_data = [];
    public array $input_file_headings = [];
    public int $selected_account = 0;

    public function index(Request $request)
    {
        return view('upload-transactions', [
            'inputFileTable' => [],
            'accounts' => $this->getAccounts(),
            'selected_account' => $this->selected_account,
            'jsFormData' => []
        ]);
    }

    public function handle_upload_form(Request $request)
    {
        switch ($request->input('form_step')) {
            case 'check_file':
                return $this->check_file($request);

            case 'store_transactions':
                return $this->store_transactions($request);
        }
    }

    private function check_file(Request $request)
    {
        $request->validate([
            'user_file' => [
                'required',
                'file',
                // new ValidCsv
            ]
        ]);

        $file = $request->file('user_file');

        switch ($file->clientExtension()) {
            case 'xlsx':
            case 'xls':
                try {
                    $data = $this->get_xlsx_data($file);
                    $this->parseXlsData($data);
                } catch (\Throwable $th) {
                    return redirect()->route('upload-page')->withInput()->withErrors([
                        'user_file' => "{$file->clientExtension()}-filen kunde inte läsas. Kontrollera att den är i rätt format. " . $th->getMessage()
                    ]);
                }
                break;

            case 'csv':
                $this->parseCsvData($file?->get());
                break;

            default:
                return redirect()->route('upload-page')->withInput()->withErrors([
                    'user_file' => 'Tillåtna format: .xlsx, .xls, .csv'
                ]);
        }

        return view('upload-transactions', [
            'inputFileTable' => [
                'headings' => $this->input_file_headings,
                'rows' => $this->input_file_data
            ],
            'accounts' => $this->getAccounts(),
            'selected_account' => $this->selected_account,
            'jsFormData' => [
                'fields' => Transaction::getFields(),
            ]
        ]);
    }

    private function get_xlsx_data($file): array
    {
        $file_extension = $file->extension();

        $file_name = time() . '.' . $file_extension;
        move_uploaded_file($file->path(), $file_name);
        $file_type = \PhpOffice\PhpSpreadsheet\IOFactory::identify($file_name);
        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader($file_type);
        $spreadsheet = $reader->load($file_name);
        unlink($file_name);
        return $spreadsheet->getActiveSheet()->toArray();
    }

    private function store_transactions(Request $request)
    {
        $field_map = $request->input('field_map');
        $input_file_data = @json_decode($request->input('input_file_data'), true);
        if (!$input_file_data) {
            return redirect()->route('upload-page');
        }
        // $input_file_headings = $this->getColumnNamesWithMapInput($input_file_data, $field_map);
        // if (!$input_file_headings) {
        //     return redirect()->route('upload-page');
        // }

        $transactions = [];
        foreach ($input_file_data['rows'] as $i => $row) {
            foreach ($row['columns'] as $file_input_key => $value) {
                $slugged = Str::slug($file_input_key);
                $db_store_key = $field_map[$slugged];
                if ($db_store_key == "0") {
                    continue;
                }
                $transactions[$i][$db_store_key] = $value;
            }
        }
        if ((count($transactions[0] ?? []) < 6)) {
            return redirect()->route('upload-page')->withInput()->withErrors([
                'input_file_data' => 'Välj fält till alla kolumner!'
            ]);
        }
        $accountId = $this->getOrStoreAccount($request);

        $defaultAccountId = (int) $request->input('default_account');
        if ($defaultAccountId === 0 && $request->input('selected_account') == 0) {
            $defaultAccountId = $accountId;
        }
        if ($defaultAccountId) {
            auth()->user()->setDefaultAccount($defaultAccountId);
        }

        $batchId = Transaction::max('batch_id') ?: 0;
        $batchId++;

        // $existingTransactions = $this->getExistingTransaction($transactions, $accountId);

        $added = [];
        $skipped = [];
        $data = [];

        foreach ($transactions as $i => $row) {
            // if ($existingTransactions[$row['verification_nr']] ?? false) {
            //     $skipped[] = $row;
            //     continue;
            // }
            $row['account_id'] = $accountId;
            $row['batch_id'] = $batchId;
            $transaction = Transaction::makeFromImport($row);
            try {
                $result = $transaction->save();
                if ($result) {
                    $added[] = $data;
                }
            } catch (\Throwable $th) {
                if ($th->getCode() === '23000') {
                    // = integrity constraint violation (duplication!)
                    $skipped[] = $row;
                } else {
                    $fields_string = implode(', ', array_map(
                        fn ($key) => "{$key}: {$data[$key]}",
                        array_keys($data)
                    ));
                    return redirect()->route('upload-page')->withInput()->withErrors([
                        'input_file_data' => "Kunde inte spara. {$fields_string}. Meddelande" . $th->getMessage()
                    ]);
                }
            }
        }


        return redirect()->route('dashboard')->with([
            'added_transactions' => $added,
            'skipped_transactions' => $skipped,
            'batch_id' => $batchId,
        ]);
    }

    /**
     *
     *
     * @param array $transactions
     * @param integer $account_id
     * @return array <int, true>
     */
    // private function getExistingTransaction(array $transactions, int $account_id): array
    // {
    //     $res = [];
    //     $existingTransactions = Transaction::select('verification_nr')
    //         ->where('account_id', $account_id)
    //         ->whereIn(
    //             'verification_nr',
    //             array_map(fn ($row) => $row['verification_nr'], $transactions)
    //         )
    //         ->get()
    //         ->toArray();

    //     foreach ($existingTransactions as $i => $row) {
    //         $res[(int) $row['verification_nr']] = true;
    //     }
    //     return $res;
    // }

    private function getOrStoreAccount(Request $request): int|RedirectResponse
    {
        if ($request->input('selected_account') == 0) {
            if (!($name = $request->input('new_account_name'))) {
                return redirect()->route('upload-page')->withInput()->withErrors([
                    'new_account_name' => 'Måste ange namn på konto'
                ]);
            }
            if (!($bank = $request->input('new_account_bank'))) {
                return redirect()->route('upload-page')->withInput()->withErrors([
                    'new_account_bank' => 'Måste ange namn på bank'
                ]);
            }
            $user = auth()->user();
            $account = new Account([
                'owner_id' => $user->id,
                'name' => $name,
                'bank' => $bank,
            ]);
            $account->save();
            return (int) $account->id;
        }
        return (int) $request->input('selected_account');
    }

    private function getAccounts()
    {
        return Account::all()
            ->sortBy('owner_id')
            ->groupBy(
                fn ($a) => $a->owner_id === auth()->user()->id ? 'own' : 'shared'
            );
    }

    private function getColumnNamesWithMapInput(array $data, array $selectedMap = []): array
    {
        $columnNames = Table::getColumnNamesFromRows($data);
        $selectedMap = array_flip($selectedMap);
        foreach ($columnNames as $colNameFromFile) {
            $id = Str::slug($colNameFromFile);
            $columnNames[$colNameFromFile] = '<strong>' . $colNameFromFile . '</strong>';
            $columnNames[$colNameFromFile] .= "<select class=\"form-select\" name=\"field_map[{$id}]\" id=\"{$id}\" class=\"custom-select\">";
            $columnNames[$colNameFromFile] .= "<option value=\"0\">Välj kolumn...</option>";
            foreach (Transaction::getImportableFields() as $db => $field) {
                $isSelected = $id === ($selectedMap[$db] ?? '') ||
                    $this->guessedFieldColumn($colNameFromFile) === $db;
                $selectedAttr = $isSelected ? 'selected="selected"' : '';
                $columnNames[$colNameFromFile] .= "<option value=\"{$db}\" {$selectedAttr}>{$field['name']}</option>";
            }
            $columnNames[$colNameFromFile] .= '</select>';
        }
        return $columnNames;
    }

    private function guessedFieldColumn(string $colNameFromFile): string
    {
        $colNameFromFile = strtolower($colNameFromFile);
        return Transaction::getAlternateFieldNames()->get($colNameFromFile, '');
    }

    private function parseCsvData(string $fileData = null): void
    {
        if (!$fileData) {
            return;
        }
        $this->input_file_data = Table::formatArrayFromCsv($fileData);
        $this->input_file_headings = $this->getColumnNamesWithMapInput($this->input_file_data);
    }

    private function parseXlsData(array $fileData): void
    {
        if (!$fileData) {
            return;
        }
        $columnRow = [];
        $couldNotFind = false;
        while (!$columnRow && !$couldNotFind) {
            $row = array_filter(array_shift($fileData));
            if (!$fileData) {
                $couldNotFind = true;
            }
            if (count($row) > 5) {
                $columnRow = $row;
            }
        }
        $this->input_file_data = Table::format_array_from_xls_array($fileData, $columnRow);
        $this->input_file_headings = $this->getColumnNamesWithMapInput($this->input_file_data);
    }
}
