<?php

namespace Tests\Unit\Services;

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
use App\Services\MetroCardService;
use Carbon\Carbon;
use Mockery;
use Tests\TestCase;

class MetroCardServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_issue_card_creates_card_using_repository(): void
    {
        $cardRepository = Mockery::mock(CardRepositoryInterface::class);
        $tripRepository = Mockery::mock(TripRepositoryInterface::class);
        $stationRepository = Mockery::mock(StationRepositoryInterface::class);
        $fareCalculator = Mockery::mock(FareCalculatorInterface::class);

        $expectedCard = new Card();
        $expectedCard->setRawAttributes([
            'id' => 1,
            'card_id' => 'CARD1001',
            'balance' => 50,
        ], true);

        $cardRepository->shouldReceive('create')
            ->once()
            ->with([
                'card_id' => 'CARD1001',
                'balance' => 50,
            ])
            ->andReturn($expectedCard);

        $service = new MetroCardService(
            $cardRepository,
            $tripRepository,
            $stationRepository,
            $fareCalculator
        );

        $card = $service->issueCard([
            'card_id' => 'CARD1001',
            'balance' => 50,
        ]);

        $this->assertSame('CARD1001', $card->card_id);
        $this->assertSame(50, $card->balance);
    }

    public function test_check_in_throws_for_duplicate_trip(): void
    {
        $this->expectException(DuplicateCheckInException::class);

        $card = new Card();
        $card->setRawAttributes([
            'id' => 1,
            'card_id' => 'CARD1001',
            'balance' => 100,
        ], true);

        $openTrip = new Trip();
        $openTrip->setRawAttributes([
            'card_id_ref' => 1,
        ], true);

        $cardRepository = Mockery::mock(CardRepositoryInterface::class);
        $tripRepository = Mockery::mock(TripRepositoryInterface::class);
        $stationRepository = Mockery::mock(StationRepositoryInterface::class);
        $fareCalculator = Mockery::mock(FareCalculatorInterface::class);

        $cardRepository->shouldReceive('findByCardId')->once()->with('CARD1001')->andReturn($card);
        $stationRepository->shouldReceive('exists')->once()->with('Central')->andReturn(true);
        $tripRepository->shouldReceive('findOpenTripByCardId')->once()->with(1)->andReturn($openTrip);

        $service = new MetroCardService(
            $cardRepository,
            $tripRepository,
            $stationRepository,
            $fareCalculator
        );

        $service->checkIn('CARD1001', 'Central', '2026-04-23 10:00:00');
    }

    public function test_check_in_throws_when_balance_is_negative(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $card = new Card();
        $card->setRawAttributes([
            'id' => 1,
            'card_id' => 'CARD1001',
            'balance' => -5,
        ], true);

        $cardRepository = Mockery::mock(CardRepositoryInterface::class);
        $tripRepository = Mockery::mock(TripRepositoryInterface::class);
        $stationRepository = Mockery::mock(StationRepositoryInterface::class);
        $fareCalculator = Mockery::mock(FareCalculatorInterface::class);

        $cardRepository->shouldReceive('findByCardId')->once()->with('CARD1001')->andReturn($card);
        $stationRepository->shouldReceive('exists')->once()->with('Central')->andReturn(true);

        $service = new MetroCardService(
            $cardRepository,
            $tripRepository,
            $stationRepository,
            $fareCalculator
        );

        $service->checkIn('CARD1001', 'Central', '2026-04-23 10:00:00');
    }

    public function test_recharge_throws_when_card_does_not_exist(): void
    {
        $this->expectException(CardNotFoundException::class);

        $cardRepository = Mockery::mock(CardRepositoryInterface::class);
        $tripRepository = Mockery::mock(TripRepositoryInterface::class);
        $stationRepository = Mockery::mock(StationRepositoryInterface::class);
        $fareCalculator = Mockery::mock(FareCalculatorInterface::class);

        $cardRepository->shouldReceive('findByCardId')->once()->with('UNKNOWN')->andReturn(null);

        $service = new MetroCardService(
            $cardRepository,
            $tripRepository,
            $stationRepository,
            $fareCalculator
        );

        $service->rechargeCard('UNKNOWN', 50);
    }

    public function test_check_out_throws_when_trip_is_not_open(): void
    {
        $this->expectException(TripNotOpenException::class);

        $card = new Card();
        $card->setRawAttributes([
            'id' => 1,
            'card_id' => 'CARD1001',
            'balance' => 100,
        ], true);

        $cardRepository = Mockery::mock(CardRepositoryInterface::class);
        $tripRepository = Mockery::mock(TripRepositoryInterface::class);
        $stationRepository = Mockery::mock(StationRepositoryInterface::class);
        $fareCalculator = Mockery::mock(FareCalculatorInterface::class);

        $cardRepository->shouldReceive('findByCardId')->once()->with('CARD1001')->andReturn($card);
        $stationRepository->shouldReceive('exists')->once()->with('Airport')->andReturn(true);
        $tripRepository->shouldReceive('findOpenTripByCardId')->once()->with(1)->andReturn(null);

        $service = new MetroCardService(
            $cardRepository,
            $tripRepository,
            $stationRepository,
            $fareCalculator
        );

        $service->checkOut('CARD1001', 'Airport', '2026-04-23 10:20:00');
    }

    public function test_check_out_throws_when_stations_are_the_same(): void
    {
        $this->expectException(SameStationException::class);

        $card = new Card();
        $card->setRawAttributes([
            'id' => 1,
            'card_id' => 'CARD1001',
            'balance' => 100,
        ], true);

        $trip = new Trip();
        $trip->setRawAttributes([
            'card_id_ref' => 1,
            'check_in_station' => 'Central',
            'check_in_time' => Carbon::parse('2026-04-23 10:00:00'),
        ], true);

        $cardRepository = Mockery::mock(CardRepositoryInterface::class);
        $tripRepository = Mockery::mock(TripRepositoryInterface::class);
        $stationRepository = Mockery::mock(StationRepositoryInterface::class);
        $fareCalculator = Mockery::mock(FareCalculatorInterface::class);

        $cardRepository->shouldReceive('findByCardId')->once()->with('CARD1001')->andReturn($card);
        $stationRepository->shouldReceive('exists')->once()->with('Central')->andReturn(true);
        $tripRepository->shouldReceive('findOpenTripByCardId')->once()->with(1)->andReturn($trip);

        $service = new MetroCardService(
            $cardRepository,
            $tripRepository,
            $stationRepository,
            $fareCalculator
        );

        $service->checkOut('CARD1001', 'Central', '2026-04-23 10:20:00');
    }
}
