<?php

namespace App\Helpers;

/* avatar initials and color helper */
class AvatarHelper
{
    private const PALETTE = [
        '#132836',
        '#1B3647',
        '#26485D',
        '#0F766E',
        '#334155',
        '#B45309',
        '#475569',
        '#1E3A4C',
    ];

    /* extract two uppercase initials */
    public static function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $letters = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            $letters .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $letters !== '' ? $letters : 'FS';
    }

    /* pick color from seed string */
    public static function colorFor(string $seed): string
    {
        $index = abs(crc32(mb_strtolower(trim($seed)))) % count(self::PALETTE);

        return self::PALETTE[$index];
    }

    /* build username slug from email */
    public static function usernameFromEmail(string $email): string
    {
        $prefix = explode('@', $email)[0] ?? 'user';
        $clean = preg_replace('/[^a-z0-9._-]/', '', mb_strtolower($prefix)) ?: 'user';

        return mb_substr($clean, 0, 40);
    }
}
