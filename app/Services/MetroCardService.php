<?php

namespace App\Services;

use App\Contracts\CardRepositoryInterface;
use App\Contracts\FareCalculatorInterface;
use App\Contracts\StationRepositoryInterface;
use App\Contracts\TripRepositoryInterface;
use App\Exceptions\Metro\CardNotFoundException;
use App\Exceptions\Metro\DuplicateCheckInException;
use App\Exceptions\Metro\SameStationException;
use App\Exceptions\Metro\TripNotOpenException;
use App\Models\Card;
use App\Models\Trip;
use Illuminate\Support\Carbon;

class MetroCardService
{
    public function __construct(
        private readonly CardRepositoryInterface $cardRepository,
        private readonly TripRepositoryInterface $tripRepository,
        private readonly StationRepositoryInterface $stationRepository,
        private readonly FareCalculatorInterface $fareCalculator
    ) {
    }

    public function issueCard(array $data): Card
    {
        return $this->cardRepository->create([
            'card_id' => $data['card_id'],
            'balance' => $data['balance'] ?? 0,
        ]);
    }

    public function rechargeCard(string $cardId, float $amount): Card
    {
        $card = $this->findCardByPublicId($cardId);

        return $this->cardRepository->addBalance($card, $amount);
    }

    public function checkIn(string $cardId, string $station, string $timestamp): Trip
    {
        $card = $this->findCardByPublicId($cardId);

        if (! $this->stationRepository->exists($station)) {
            throw new \InvalidArgumentException('Invalid station');
        }

        if ($card->balance < 0) {
            throw new \InvalidArgumentException('Check-in is not allowed when card balance is negative');
        }

        if ($this->tripRepository->findOpenTripByCardId($card->id)) {
            throw new DuplicateCheckInException('Duplicate check-in is not allowed');
        }

        return $this->tripRepository->createCheckIn(
            $card->id,
            $station,
            Carbon::parse($timestamp)
        );
    }

    public function checkOut(string $cardId, string $station, string $timestamp): array
    {
        $card = $this->findCardByPublicId($cardId);

        if (! $this->stationRepository->exists($station)) {
            throw new \InvalidArgumentException('Invalid station');
        }

        $trip = $this->tripRepository->findOpenTripByCardId($card->id);

        if (! $trip) {
            throw new TripNotOpenException('Card is not checked in');
        }

        $checkOutTime = Carbon::parse($timestamp);

        if ($trip->check_in_station === $station) {
            throw new SameStationException('Check-out station must be different from check-in station');
        }

        $fare = $this->fareCalculator->calculate($trip->check_in_time, $checkOutTime);

        $updatedTrip = $this->tripRepository->complete($trip, $station, $checkOutTime, $fare);
        $updatedCard = $this->cardRepository->deductBalance($card, $fare);

        return [
            'card' => $updatedCard,
            'trip' => $updatedTrip,
            'fare' => $fare,
        ];
    }

    private function findCardByPublicId(string $cardId): Card
    {
        $card = $this->cardRepository->findByCardId($cardId);

        if (! $card) {
            throw new CardNotFoundException('Card not found');
        }

        return $card;
    }
}
