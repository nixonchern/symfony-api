<?php

namespace App\App\Clients\Domain\Services;

use App\App\Clients\Domain\Enums\InsuranceSum;
use App\App\Clients\Domain\Models\CostOfInsuranceVzr;
use App\App\Clients\Domain\ValuesObjects\CurrencyRateVO;
use App\App\Clients\Domain\ValuesObjects\TravelPeriodVO;

final readonly class CostOfInsuranceCalculator
{
    public function __construct(private InsuranceTariff $tariff)
    {
    }

    public function calculate(
        InsuranceSum   $sum,
        TravelPeriodVO $period,
        CurrencyRateVO $rate,
    ): CostOfInsuranceVzr
    {
        $days = $period->days();
        $coefficient = $this->tariff->dailyCoefficient($sum);
        $premium = $coefficient * $days;

        return new CostOfInsuranceVzr(
            costInCurrency: round($premium, 2),
            costInRubles: round($premium * $rate->value, 2),
            days: $days,
            dailyCoefficient: $coefficient,
            currencyRate: round($rate->value, 4),
            insuranceSum: $sum->value,
        );
    }
}
