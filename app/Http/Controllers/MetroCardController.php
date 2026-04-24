<?php

namespace App\Http\Controllers;

use App\Exceptions\Metro\CardNotFoundException;
use App\Exceptions\Metro\DuplicateCheckInException;
use App\Exceptions\Metro\InsufficientBalanceException;
use App\Exceptions\Metro\InvalidTravelTimeException;
use App\Exceptions\Metro\SameStationException;
use App\Exceptions\Metro\TripNotOpenException;
use App\Http\Requests\IssueCardRequest;
use App\Http\Requests\RechargeCardRequest;
use App\Http\Requests\TravelRequest;
use App\Services\MetroCardService;
use Illuminate\Http\JsonResponse;

class MetroCardController extends Controller
{
    public function __construct(
        private readonly MetroCardService $metroCardService
    ) {
    }

    /**
     * Issue a new metro card with an optional opening balance.
     */
    public function issue(IssueCardRequest $request): JsonResponse
    {
        $card = $this->metroCardService->issueCard($request->validated());

        return response()->json($card, 201);
    }

    /**
     * Recharge the given card with the supplied amount.
     */
    public function recharge(RechargeCardRequest $request, string $cardId): JsonResponse
    {
        try {
            $card = $this->metroCardService->rechargeCard($cardId, (float) $request->validated('amount'));

            return response()->json([
                'message' => 'Card recharged successfully',
                'data' => $card,
            ]);
        } catch (CardNotFoundException $exception) {
            return response()->json(['message' => $exception->getMessage()], 404);
        }
    }

    /**
     * Mark the start of travel for the given card.
     */
    public function checkIn(TravelRequest $request, string $cardId): JsonResponse
    {
        try {
            $trip = $this->metroCardService->checkIn(
                $cardId,
                $request->validated('station'),
                $request->validated('timestamp')
            );

            return response()->json([
                'message' => 'Checked in successfully',
                'data' => $trip,
            ], 201);
        } catch (CardNotFoundException $exception) {
            return response()->json(['message' => $exception->getMessage()], 404);
        } catch (DuplicateCheckInException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (InsufficientBalanceException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (\InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }
    }

    /**
     * Finish travel, calculate fare, and deduct it from the card.
     */
    public function checkOut(TravelRequest $request, string $cardId): JsonResponse
    {
        try {
            $result = $this->metroCardService->checkOut(
                $cardId,
                $request->validated('station'),
                $request->validated('timestamp')
            );

            return response()->json([
                'message' => 'Checked out successfully',
                'fare' => $result['fare'],
                'remaining_balance' => $result['card']->balance,
                'trip' => $result['trip'],
            ]);
        } catch (CardNotFoundException $exception) {
            return response()->json(['message' => $exception->getMessage()], 404);
        } catch (TripNotOpenException|InvalidTravelTimeException|SameStationException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (\InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }
    }
}
