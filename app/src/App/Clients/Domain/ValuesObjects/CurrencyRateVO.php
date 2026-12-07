<?php

namespace App\App\Clients\Domain\ValuesObjects;

use App\App\Clients\Domain\Exceptions\CurrencyRateUnavailableException;

final readonly class CurrencyRateVO
{
    public function __construct(public float $value)
    {
        if (!is_finite($value) || $value <= 0) {
            throw new CurrencyRateUnavailableException();
        }
    }
}
