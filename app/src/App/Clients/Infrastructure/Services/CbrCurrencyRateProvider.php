<?php

namespace App\App\Clients\Infrastructure\Services;

use App\App\Clients\Domain\Enums\Currency;
use App\App\Clients\Domain\Exceptions\CurrencyRateUnavailableException;
use App\App\Clients\Domain\Services\CurrencyRateProviderInterface;
use App\App\Clients\Domain\ValuesObjects\CurrencyRateVO;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class CbrCurrencyRateProvider implements CurrencyRateProviderInterface
{
    private const CBR_URL = 'https://www.cbr.ru/scripts/XML_daily.asp';

    public function __construct(private HttpClientInterface $httpClient)
    {
    }

    public function getRate(Currency $currency, \DateTimeImmutable $date): CurrencyRateVO
    {
        try {
            $content = $this->httpClient->request('GET', self::CBR_URL, [
                'query' => ['date_req' => $date->format('d/m/Y')],
                'max_duration' => 5,
            ])->getContent();
        } catch (ExceptionInterface $exception) {
            throw new CurrencyRateUnavailableException(previous: $exception);
        }

        $xml = @simplexml_load_string($content, options: LIBXML_NONET);
        if ($xml === false) {
            throw new CurrencyRateUnavailableException();
        }

        foreach ($xml->Valute as $item) {
            if ((string)$item->CharCode !== $currency->value) {
                continue;
            }

            $value = str_replace(',', '.', trim((string)$item->Value));
            $nominal = trim((string)$item->Nominal);
            if (!preg_match('/^\d+(\.\d+)?$/D', $value) || !ctype_digit($nominal) || (int)$nominal < 1) {
                throw new CurrencyRateUnavailableException();
            }

            return new CurrencyRateVO((float)$value / (int)$nominal);
        }

        throw new CurrencyRateUnavailableException();
    }
}
