<?php

namespace App\App\Clients\Domain\Models;

final readonly class CostOfInsuranceVzr
{
    public function __construct(
        public float $costInCurrency,
        public float $costInRubles,
        public int   $days,
        public float $dailyCoefficient,
        public float $currencyRate,
        public int   $insuranceSum,
    )
    {
    }
}
