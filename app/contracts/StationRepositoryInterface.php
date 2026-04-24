<?php

namespace App\Contracts;

interface StationRepositoryInterface
{
    public function all(): array;

    public function exists(string $station): bool;
}
