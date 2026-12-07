<?php

namespace App\App\Clients\Domain\Exceptions;

final class UnsupportedInsuranceSumException extends \DomainException
{
    public function __construct(int $sum)
    {
        parent::__construct(sprintf('Страховая сумма %d не поддерживается.', $sum));
    }
}
