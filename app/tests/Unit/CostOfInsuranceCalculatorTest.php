<?php

namespace App\Tests\Unit;

use App\App\Clients\Domain\Enums\InsuranceSum;
use App\App\Clients\Domain\Services\CostOfInsuranceCalculator;
use App\App\Clients\Domain\Services\InsuranceTariff;
use App\App\Clients\Domain\ValuesObjects\CurrencyRateVO;
use App\App\Clients\Domain\ValuesObjects\TravelPeriodVO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CostOfInsuranceCalculatorTest extends TestCase
{
    #[DataProvider('trips')]
    public function testInclusiveDaysAndPremium(
        InsuranceSum $sum,
        string       $start,
        string       $end,
        int          $days,
        float        $coefficient,
        float        $premium,
        float        $rubles,
    ): void
    {
        $period = TravelPeriodVO::fromDates($start, $end, new \DateTimeImmutable('2025-09-30 Europe/Moscow'));
        $calculator = new CostOfInsuranceCalculator(new InsuranceTariff());

        $result = $calculator->calculate($sum, $period, new CurrencyRateVO(80));

        self::assertSame($days, $result->days);
        self::assertSame($coefficient, $result->dailyCoefficient);
        self::assertSame($premium, $result->costInCurrency);
        self::assertSame($rubles, $result->costInRubles);
        self::assertSame($sum->value, $result->insuranceSum);
    }

    public static function trips(): iterable
    {
        yield 'specification example' => [InsuranceSum::ThirtyThousand, '2025-10-01', '2025-10-03', 3, 0.6, 1.8, 144.0];
        yield 'single day' => [InsuranceSum::FiftyThousand, '2025-10-01', '2025-10-01', 1, 0.8, 0.8, 64.0];
        yield 'new year' => [InsuranceSum::ThirtyThousand, '2025-12-31', '2026-01-01', 2, 0.6, 1.2, 96.0];
        yield 'leap day' => [InsuranceSum::FiftyThousand, '2028-02-28', '2028-03-01', 3, 0.8, 2.4, 192.0];
    }
}
