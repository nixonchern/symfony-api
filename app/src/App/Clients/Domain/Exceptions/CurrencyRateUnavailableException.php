<?php

namespace App\App\Clients\Domain\Exceptions;

final class CurrencyRateUnavailableException extends \RuntimeException
{
    public function __construct(?\Throwable $previous = null)
    {
        parent::__construct('Не удалось получить курс валюты.', previous: $previous);
    }
}
