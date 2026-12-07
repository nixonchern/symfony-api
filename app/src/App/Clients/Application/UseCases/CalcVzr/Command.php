<?php

namespace App\App\Clients\Application\UseCases\CalcVzr;

final readonly class Command
{
    public function __construct(
        public int    $sum,
        public string $startDate,
        public string $endDate,
        public string $code,
    )
    {
    }
}
