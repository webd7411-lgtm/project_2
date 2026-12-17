<?php

if (! function_exists('fmt_qty')) {
    /**
     * Quantity/number display with thousands commas and no unnecessary .00
     * e.g. 1000 => 1,000 | 1000.50 => 1,000.5
     */
    function fmt_qty($value, int $decimals = 2): string
    {
        $formatted = number_format((float) $value, $decimals);

        if ($decimals > 0) {
            $formatted = rtrim(rtrim($formatted, '0'), '.');

            if ($formatted === '' || $formatted === '-') {
                $formatted = '0';
            }
        }

        return $formatted;
    }
}

if (! function_exists('fmt_money')) {
    /**
     * Money display with two decimals and thousands commas.
     */
    function fmt_money($value): string
    {
        return number_format((float) $value, 2);
    }
}
