<?php

namespace App\Support;

class Phone
{
    /**
     * Normalize a Bangladeshi mobile number to 01XXXXXXXXX.
     */
    public static function normalize(?string $phone): string
    {
        $clean = preg_replace('/[\s\-()]+/', '', trim((string) $phone));

        if ($clean === null || $clean === '') {
            return '';
        }

        if (str_starts_with($clean, '+88')) {
            $clean = substr($clean, 3);
        } elseif (str_starts_with($clean, '88')) {
            $clean = substr($clean, 2);
        }

        return $clean;
    }

    public static function isValid(?string $phone): bool
    {
        return (bool) preg_match('/^01[3-9][0-9]{8}$/', self::normalize($phone));
    }
}
