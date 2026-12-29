<?php

namespace App\Helpers;

/* avatar initials and color helper */
class AvatarHelper
{
    private const PALETTE = [
        '#4F46E5',
        '#7C3AED',
        '#0EA5E9',
        '#0891B2',
        '#059669',
        '#D97706',
        '#E11D48',
        '#6366F1',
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
