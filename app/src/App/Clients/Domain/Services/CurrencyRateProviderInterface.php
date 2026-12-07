<?php

namespace App\App\Clients\Domain\Services;

use App\App\Clients\Domain\Enums\Currency;
use App\App\Clients\Domain\ValuesObjects\CurrencyRateVO;

interface CurrencyRateProviderInterface
{
    public function getRate(Currency $currency, \DateTimeImmutable $date): CurrencyRateVO;
}
