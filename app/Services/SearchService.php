<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class SearchService
{
    public function supportsFullText(): bool
    {
        return DB::connection()->getDriverName() === 'mysql';
    }

    public function booleanQuery(string $search, int $maxTerms = 6): ?string
    {
        if (! $this->supportsFullText()) {
            return null;
        }

        $terms = preg_split('/[^\p{L}\p{N}]+/u', trim($search), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $terms = array_slice(array_values(array_unique($terms)), 0, $maxTerms);
        $terms = array_values(array_filter($terms, fn (string $term): bool => mb_strlen($term) >= 3));

        if ($terms === []) {
            return null;
        }

        return implode(' ', array_map(fn (string $term): string => '+'.$term.'*', $terms));
    }
}
