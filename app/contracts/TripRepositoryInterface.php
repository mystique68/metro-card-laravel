<?php

namespace App\Contracts;

use App\Models\Trip;
use Carbon\CarbonInterface;

interface TripRepositoryInterface
{
    public function createCheckIn(int $cardPrimaryKey, string $station, CarbonInterface $timestamp): Trip;

    public function findOpenTripByCardId(int $cardPrimaryKey): ?Trip;

    public function complete(Trip $trip, string $station, CarbonInterface $timestamp, float $fare): Trip;
}
