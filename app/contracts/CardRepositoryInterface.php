<?php

namespace App\Contracts;

use App\Models\Card;

interface CardRepositoryInterface
{
    public function create(array $data): Card;

    public function findByCardId(string $cardId): ?Card;

    public function addBalance(Card $card, float $amount): Card;

    public function deductBalance(Card $card, float $amount): Card;
}
