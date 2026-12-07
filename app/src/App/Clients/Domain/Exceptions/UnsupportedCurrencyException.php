<?php

namespace App\App\Clients\Domain\Exceptions;

final class UnsupportedCurrencyException extends \DomainException
{
    public function __construct(string $code)
    {
        parent::__construct("Код валюты '$code' не поддерживается");
    }
}

