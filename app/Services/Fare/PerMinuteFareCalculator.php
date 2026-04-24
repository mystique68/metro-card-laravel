<?php

namespace App\Services\Fare;

use App\Contracts\FareCalculatorInterface;
use Carbon\CarbonInterface;

class PerMinuteFareCalculator implements FareCalculatorInterface
{
    /**
     * Calculate fare at 1 rupee per minute.
     */
    public function calculate(CarbonInterface $checkInTime, CarbonInterface $checkOutTime): float
    {
        return (float) $checkInTime->diffInMinutes($checkOutTime);
    }
}
