<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use App\Livewire\Table;

class ValidCsv implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @param  \Closure(string): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     * @return void
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            $file_data = $value->get();
        } catch (\Throwable $th) {
            $fail('Filen är i fel format. Meddelande: ' . $th->getMessage());
        }
        try {
            $arr = Table::formatArrayFromCsv($file_data);
        } catch (\Throwable $th) {
            $fail('Filen är i fel format. Meddelande: ' . $th->getMessage());
        }
    }
}
