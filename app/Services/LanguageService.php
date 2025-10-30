<?php

namespace App\Services;

class LanguageService
{
    public static function extractWords(string $text): array
    {
        $quotedParts = [];
        if (preg_match_all("/(?:(?:\"(?:\\\\\"|[^\"])+\")|(?:'(?:\\\'|[^'])+'))/is", $text, $m)) {
            $quotedParts = $m[0];
            foreach ($quotedParts as $i => $quote) {
                $text = str_replace($quote, '', $text);
                $quotedParts[$i] = trim(str_replace(['"', "'"], '', $quote));
            }
        }
        $arr = array_map(
            'strtolower',
            array_filter(
                array_map('trim', preg_split("/[^a-zA-ZåÅäÄöÖ0-9]/", $text))
            )
        );
        $arr = [...$arr, ...$quotedParts];
        $byKey = array_flip($arr);
        foreach (self::transactionStopWords() as $word) {
            unset($byKey[$word]);
        }
        return array_flip($byKey);
    }

    public static function transactionStopWords(): array
    {
        return explode('|', 'ab|malmö|malmo');
    }
}
