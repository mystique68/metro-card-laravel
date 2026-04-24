<?php

namespace App\Repositories;

use App\Contracts\TripRepositoryInterface;
use App\Models\Trip;
use Carbon\CarbonInterface;

class EloquentTripRepository implements TripRepositoryInterface
{
    public function createCheckIn(int $cardPrimaryKey, string $station, CarbonInterface $timestamp): Trip
    {
        return Trip::create([
            'card_id_ref' => $cardPrimaryKey,
            'check_in_station' => $station,
            'check_in_time' => $timestamp,
        ]);
    }

    public function findOpenTripByCardId(int $cardPrimaryKey): ?Trip
    {
        return Trip::where('card_id_ref', $cardPrimaryKey)
            ->whereNull('check_out_time')
            ->first();
    }

    public function complete(Trip $trip, string $station, CarbonInterface $timestamp, float $fare): Trip
    {
        $trip->update([
            'check_out_station' => $station,
            'check_out_time' => $timestamp,
            'fare' => $fare,
        ]);

        return $trip->refresh();
    }
}
