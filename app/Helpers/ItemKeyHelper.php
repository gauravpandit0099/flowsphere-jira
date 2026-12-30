<?php

namespace App\Helpers;

/* work item key and code helper */
class ItemKeyHelper
{
    /* normalize project short code */
    public static function normalizeCode(string $raw): string
    {
        $clean = preg_replace('/[^A-Za-z0-9]/', '', $raw) ?: 'PRJ';

        return mb_strtoupper(mb_substr($clean, 0, 8));
    }

    /* format unique work item code */
    public static function formatItemCode(string $projectCode, int $sequence): string
    {
        return mb_strtoupper($projectCode).'-'.$sequence;
    }
}
