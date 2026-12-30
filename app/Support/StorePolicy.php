<?php

namespace App\Support;

final class StorePolicy
{
    public static function returns(): array
    {
        return [
            '@type' => 'MerchantReturnPolicy',
            'applicableCountry' => 'TR',
            'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
            'merchantReturnDays' => 14,
        ];
    }
}
