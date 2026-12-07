<?php

namespace App\Http\Api\V1\Controllers\Vzr\Calc;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;

#[ApiResource(
    operations: [
        new Post(
            uriTemplate: '/client/vzr/calc',
            controller: Action::class,
            input: Request::class,
            read: false,
            deserialize: false,
            validate: false,
            write: false,
            status: 200,
        ),
    ],
)]
final readonly class Response
{
    public function __construct(
        public float $costInCurrency,
        public float $costInRubles,
        public int   $days,
        public float $dailyCoefficient,
        public float $currencyRate,
        public int   $insuranceSum,
    )
    {
    }
}
