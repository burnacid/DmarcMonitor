<?php

namespace App\Rules;

use App\Support\SpfRecord;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * One or more SPF mechanisms separated by spaces, as an SPF preset adds
 * them to a record: "include:_spf.example.com ip4:192.0.2.0/24".
 */
class SpfMechanisms implements ValidationRule
{
    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $words = preg_split('/\s+/', trim((string) $value), -1, PREG_SPLIT_NO_EMPTY);

        foreach ($words as $word) {
            $error = $this->wordError($word);

            if ($error !== null) {
                $fail(__(':term: :error', ['term' => $word, 'error' => $error]));

                return;
            }
        }
    }

    private function wordError(string $word): ?string
    {
        $term = SpfRecord::parse($word)[0] ?? null;

        if ($term === null || ($term['argument'] !== '' && ! str_starts_with($term['argument'], ':'))) {
            return __('Write each mechanism as name:value, e.g. include:_spf.example.com.');
        }

        return SpfRecord::mechanismValueError($term['name'], substr($term['argument'], 1));
    }
}
