<?php

namespace App\App\Clients\Application\UseCases\CalcVzr;

use App\App\Clients\Domain\Enums\Currency;
use App\App\Clients\Domain\Enums\InsuranceSum;
use App\App\Clients\Domain\Exceptions\UnsupportedCurrencyException;
use App\App\Clients\Domain\Exceptions\UnsupportedInsuranceSumException;
use App\App\Clients\Domain\Models\CostOfInsuranceVzr;
use App\App\Clients\Domain\Services\CostOfInsuranceCalculator;
use App\App\Clients\Domain\Services\CurrencyRateProviderInterface;
use App\App\Clients\Domain\ValuesObjects\TravelPeriodVO;
use Psr\Clock\ClockInterface;

final readonly class Handler
{
    public function __construct(
        private ClockInterface                $clock,
        private CurrencyRateProviderInterface $rateProvider,
        private CostOfInsuranceCalculator     $calculator,
    )
    {
    }

    public function __invoke(Command $command): CostOfInsuranceVzr
    {
        $sum = InsuranceSum::tryFrom($command->sum)
            ?? throw new UnsupportedInsuranceSumException($command->sum);
        $currency = Currency::tryFrom($command->code)
            ?? throw new UnsupportedCurrencyException($command->code);
        $today = $this->clock->now()->setTimezone(new \DateTimeZone('Europe/Moscow'))->setTime(0, 0);
        $period = TravelPeriodVO::fromDates($command->startDate, $command->endDate, $today);

        return $this->calculator->calculate($sum, $period, $this->rateProvider->getRate($currency, $today));
    }
}
