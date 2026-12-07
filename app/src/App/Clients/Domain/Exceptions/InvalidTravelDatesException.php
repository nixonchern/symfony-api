<?php

namespace App\App\Clients\Domain\Exceptions;

final class InvalidTravelDatesException extends \DomainException
{
    public function __construct(string $message = 'Дата начала поездки не может быть позже даты окончания.')
    {
        parent::__construct($message);
    }
}
