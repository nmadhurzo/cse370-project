<?php

namespace App\Http\Requests\Concerns;

trait NormalizesBangladeshiPhone
{
    /**
     * Bangladeshi mobile number in local format, e.g. 01712345678.
     */
    protected const string PHONE_PATTERN = '/^01[3-9]\d{8}$/';

    /**
     * Strip spaces, dashes and the +88 country code so "+880 1712-345678" is stored as "01712345678".
     */
    protected function normalizedPhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $digits = preg_replace('/[\s\-()]/', '', $phone);

        return preg_replace('/^\+?88(?=01)/', '', $digits);
    }
}
