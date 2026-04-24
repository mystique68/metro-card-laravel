<?php

namespace App\Providers;

use App\Contracts\CardRepositoryInterface;
use App\Contracts\FareCalculatorInterface;
use App\Contracts\StationRepositoryInterface;
use App\Contracts\TripRepositoryInterface;
use App\Repositories\ConfigStationRepository;
use App\Repositories\EloquentCardRepository;
use App\Repositories\EloquentTripRepository;
use App\Services\Fare\PerMinuteFareCalculator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register application services and interface bindings.
     */
    public function register(): void
    {
        $this->app->bind(CardRepositoryInterface::class, EloquentCardRepository::class);
        $this->app->bind(TripRepositoryInterface::class, EloquentTripRepository::class);
        $this->app->bind(StationRepositoryInterface::class, ConfigStationRepository::class);
        $this->app->bind(FareCalculatorInterface::class, PerMinuteFareCalculator::class);
    }


    public function boot(): void
    {
    }
}
