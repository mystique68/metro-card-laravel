<?php

namespace App\Repositories;

use App\Contracts\CardRepositoryInterface;
use App\Models\Card;

class EloquentCardRepository implements CardRepositoryInterface
{
    public function create(array $data): Card
    {
        return Card::create($data);
    }

    public function findByCardId(string $cardId): ?Card
    {
        return Card::where('card_id', $cardId)->first();
    }

    public function addBalance(Card $card, float $amount): Card
    {
        $card->increment('balance', $amount);

        return $card->refresh();
    }

    public function deductBalance(Card $card, float $amount): Card
    {
        $card->decrement('balance', $amount);

        return $card->refresh();
    }
}
