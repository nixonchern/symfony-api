<?php

namespace App\Http\Api\V1\Controllers\Vzr\Calc;

final readonly class Request
{
    public function __construct(
        public int    $sum,
        public string $startDate,
        public string $endDate,
        public string $code,
    )
    {
    }

    public static function fromArray(array $data): self
    {
        if (!is_int($data['sum'] ?? null)) {
            throw new \InvalidArgumentException('Поле sum должно быть целым числом.');
        }

        foreach (['startDate', 'endDate', 'code'] as $field) {
            if (!is_string($data[$field] ?? null)) {
                throw new \InvalidArgumentException("Поле $field должно быть строкой.");
            }
        }

        return new self($data['sum'], $data['startDate'], $data['endDate'], $data['code']);
    }
}
