<?php

namespace App\Support;

class Currency
{
    /**
     * Format a numeric amount in INR using the Indian numbering system (lakh/crore).
     */
    public static function formatInr(string|int|float|null $amount, bool $withSymbol = true): string
    {
        if ($amount === null || $amount === '') {
            $amount = '0';
        }

        $normalized = number_format((float) $amount, 2, '.', '');
        $isNegative = str_starts_with($normalized, '-');
        if ($isNegative) {
            $normalized = substr($normalized, 1);
        }

        [$integerPart, $decimalPart] = explode('.', $normalized);

        if (strlen($integerPart) > 3) {
            $lastThree = substr($integerPart, -3);
            $rest = substr($integerPart, 0, -3);
            $restFormatted = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $formattedInt = $restFormatted.','.$lastThree;
        } else {
            $formattedInt = $integerPart;
        }

        $prefix = $isNegative ? '-' : '';
        $symbol = $withSymbol ? '₹' : '';

        return $prefix.$symbol.$formattedInt.'.'.$decimalPart;
    }
}
