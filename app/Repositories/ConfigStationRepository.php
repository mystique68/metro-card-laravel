<?php

namespace App\Repositories;

use App\Contracts\StationRepositoryInterface;

class ConfigStationRepository implements StationRepositoryInterface
{
    public function all(): array
    {
        return config('metro.stations', []);
    }

    public function exists(string $station): bool
    {
        return in_array($station, $this->all(), true);
    }
}
