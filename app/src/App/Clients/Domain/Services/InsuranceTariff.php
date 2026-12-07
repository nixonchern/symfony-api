<?php

namespace App\App\Clients\Domain\Services;

use App\App\Clients\Domain\Enums\InsuranceSum;

final class InsuranceTariff
{
    public function dailyCoefficient(InsuranceSum $sum): float
    {
        return match ($sum) {
            InsuranceSum::ThirtyThousand => 0.6,
            InsuranceSum::FiftyThousand => 0.8,
        };
    }
}
