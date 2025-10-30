<?php

namespace App\Livewire;

use App\Http\Resources\HtmlAttributes;
use Livewire\Component;
use App\Services\Column;
use Illuminate\Support\Collection;

class Table extends Component
{

    public array $columns;
    public array $data;
    public int $start_at;
    public int $end_at;

    public string $class;

    public string $main_attributes;

    public function render()
    {
        return view('livewire.table');
    }

    public function mount($data, string $class = '', $startAt = null, $endAt = null)
    {
        $this->class = $class;
        if (!($data['headings'] ?: false)) {
            $keys = array_keys($data['rows'][0] ?? []);
            $this->columns = array_combine($keys, $keys);
        } else {
            $this->columns = $data['headings'] ?? [];
        }
        $this->data = $data['rows'];
        $main_attributes = HtmlAttributes::make($data['attributes'] ?? []);
        $main_attributes->set('class', 'w-full text-sm text-left text-gray-500 w-100');
        $this->main_attributes = $main_attributes->get_string();
        $this->start_at = $startAt ?? 0;
        $this->end_at = $endAt ?? count($data['rows']);
    }

    public static function formatArrayFromCsv(string $fileData): array
    {
        $parsedData = [];
        $lines = explode("\n", trim($fileData));
        $columns = array_map('trim', explode(",", array_shift($lines)));

        try {
            $current_line = 1;
            foreach ($lines as $line) {
                $parsedData[] = [
                    'columns' => array_combine($columns, explode(",", $line))
                ];
                $current_line++;
            }
        } catch (\Throwable $th) {
            throw new \Exception("Rad $current_line: \"$line\", fel: " . $th->getMessage());
        }
        return $parsedData;
    }

    public static function format_array_from_xls_array(array $file_data, array $column_row): array
    {
        $res = [];
        foreach ($file_data as $row) {
            $res[] = [
                'columns' => array_combine($column_row, array_filter($row, fn ($cell) => !is_null($cell)))
            ];
        }
        return $res;
    }

    public static function get_column_names_from_csv(string $file_data): array
    {
        $lines = explode("\n", trim($file_data));
        $names = array_map('trim', explode(",", array_shift($lines)));
        return array_combine($names, $names);
    }

    public static function getColumnNamesFromRows(array $rows): array
    {
        $names = array_map('trim', array_keys($rows[0]['columns'] ?? []));
        return array_combine($names, $names);
    }
}
