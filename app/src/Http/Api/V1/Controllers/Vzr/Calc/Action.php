<?php

namespace App\Http\Api\V1\Controllers\Vzr\Calc;

use App\App\Clients\Application\UseCases\CalcVzr\Command;
use App\App\Clients\Application\UseCases\CalcVzr\Handler;
use App\App\Clients\Domain\Exceptions\CurrencyRateUnavailableException;
use App\App\Clients\Domain\Exceptions\InvalidTravelDatesException;
use App\App\Clients\Domain\Exceptions\UnsupportedCurrencyException;
use App\App\Clients\Domain\Exceptions\UnsupportedInsuranceSumException;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request as HttpRequest;
use Symfony\Component\HttpKernel\Attribute\AsController;

#[AsController]
final readonly class Action
{
    public function __construct(private Handler $handler)
    {
    }

    public function __invoke(HttpRequest $request): JsonResponse
    {
        try {
            $input = Request::fromArray($request->toArray());
        } catch (JsonException) {
            return new JsonResponse(['error' => 'Ожидается JSON-объект.'], 400);
        } catch (\InvalidArgumentException $exception) {
            return new JsonResponse(['error' => $exception->getMessage()], 422);
        }

        try {
            $result = ($this->handler)(new Command(
                sum: $input->sum,
                startDate: $input->startDate,
                endDate: $input->endDate,
                code: $input->code,
            ));
        } catch (InvalidTravelDatesException|UnsupportedCurrencyException|UnsupportedInsuranceSumException $exception) {
            return new JsonResponse(['error' => $exception->getMessage()], 422);
        } catch (CurrencyRateUnavailableException $exception) {
            return new JsonResponse(['error' => $exception->getMessage()], 502);
        }

        return new JsonResponse(new Response(
            costInCurrency: $result->costInCurrency,
            costInRubles: $result->costInRubles,
            days: $result->days,
            dailyCoefficient: $result->dailyCoefficient,
            currencyRate: $result->currencyRate,
            insuranceSum: $result->insuranceSum,
        ));
    }
}
