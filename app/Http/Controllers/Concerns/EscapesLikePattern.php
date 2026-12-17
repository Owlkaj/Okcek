<?php

namespace App\Http\Controllers\Concerns;

trait EscapesLikePattern
{
    /**
     * Membersihkan input pencarian teks agar aman dari nilai non-skalar dan batas panjang.
     */
    protected function normalizeSearchQuery(mixed $rawQuery, ?int $maxLength = null): string
    {
        if (! is_string($rawQuery)) {
            return '';
        }

        $trimmed = trim($rawQuery);

        if ($maxLength !== null && $maxLength > 0) {
            return mb_substr($trimmed, 0, $maxLength);
        }

        return $trimmed;
    }

    /**
     * Membentuk pola pencarian LIKE huruf kecil dengan escape wildcard (\, %, _).
     */
    protected function buildLikePattern(string $query): ?string
    {
        if ($query === '') {
            return null;
        }

        return '%'.$this->escapeLikePattern(mb_strtolower($query)).'%';
    }

    /**
     * Mengembalikan ekspresi SQL LIKE portabel (PostgreSQL 17 & SQLite) dengan ESCAPE '\'.
     */
    protected function likeClause(string $expression = 'nama'): string
    {
        return "LOWER({$expression}) LIKE ? ESCAPE '\\'";
    }

    /**
     * Mengamankan karakter wildcard LIKE (\, %, _) agar diperlakukan sebagai karakter literal.
     */
    protected function escapeLikePattern(string $value): string
    {
        return strtr($value, [
            '\\' => '\\\\',
            '%' => '\\%',
            '_' => '\\_',
        ]);
    }
}
