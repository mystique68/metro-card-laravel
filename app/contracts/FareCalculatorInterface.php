<?php

namespace App\Contracts;

use Carbon\CarbonInterface;

interface FareCalculatorInterface
{
    /**
     * Calculate fare using the supplied check-in and check-out times.
     */
    public function calculate(CarbonInterface $checkInTime, CarbonInterface $checkOutTime): float;
}
