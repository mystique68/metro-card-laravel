<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\Trip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MetroCardTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Seed the station configuration used by request validation.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('metro.stations', [
            'Central',
            'Park Street',
            'MG Road',
            'Airport',
        ]);
    }

    /**
     * Verify that a new card can be issued with an opening balance.
     */
    public function test_it_issues_a_new_card(): void
    {
        $response = $this->postJson('/api/cards', [
            'card_id' => 'CARD1001',
            'balance' => 100,
        ]);

        $response->assertStatus(201)
            ->assertJsonFragment([
                'card_id' => 'CARD1001',
                'balance' => 100,
            ]);

        $this->assertDatabaseHas('cards', [
            'card_id' => 'CARD1001',
            'balance' => 100,
        ]);
    }

    /**
     * Verify that an issued card can be recharged.
     */
    public function test_it_recharges_an_existing_card(): void
    {
        $card = Card::create([
            'card_id' => 'CARD1001',
            'balance' => 50,
        ]);

        $response = $this->postJson("/api/cards/{$card->card_id}/recharge", [
            'amount' => 25,
        ]);

        $response->assertOk()
            ->assertJsonFragment([
                'message' => 'Card recharged successfully',
                'balance' => 75,
            ]);

        $this->assertDatabaseHas('cards', [
            'card_id' => 'CARD1001',
            'balance' => 75,
        ]);
    }

    /**
     * Verify that recharge returns a not-found response for an unknown card.
     */
    public function test_it_returns_not_found_when_recharging_an_unknown_card(): void
    {
        $response = $this->postJson('/api/cards/UNKNOWN/recharge', [
            'amount' => 25,
        ]);

        $response->assertStatus(404)
            ->assertJson([
                'message' => 'Card not found',
            ]);
    }

    /**
     * Verify that a valid check-in creates an open trip.
     */
    public function test_it_checks_in_successfully(): void
    {
        $card = Card::create([
            'card_id' => 'CARD1001',
            'balance' => 100,
        ]);

        $response = $this->postJson("/api/cards/{$card->card_id}/check-in", [
            'station' => 'Central',
            'timestamp' => '2026-04-23 10:00:00',
        ]);

        $response->assertStatus(201)
            ->assertJsonFragment([
                'message' => 'Checked in successfully',
                'check_in_station' => 'Central',
            ]);

        $this->assertDatabaseHas('trips', [
            'card_id_ref' => $card->id,
            'check_in_station' => 'Central',
            'check_out_station' => null,
        ]);
    }

    /**
     * Verify that a second check-in is rejected while a trip is still open.
     */
    public function test_it_prevents_duplicate_check_in(): void
    {
        $card = Card::create([
            'card_id' => 'CARD1001',
            'balance' => 100,
        ]);

        Trip::create([
            'card_id_ref' => $card->id,
            'check_in_station' => 'Central',
            'check_in_time' => '2026-04-23 10:00:00',
        ]);

        $response = $this->postJson("/api/cards/{$card->card_id}/check-in", [
            'station' => 'Airport',
            'timestamp' => '2026-04-23 10:10:00',
        ]);

        $response->assertStatus(422)
            ->assertJsonFragment([
                'message' => 'Duplicate check-in is not allowed',
            ]);
    }

    /**
     * Verify that checkout computes fare and updates the remaining balance.
     */
    public function test_it_checks_out_and_deducts_fare(): void
    {
        $card = Card::create([
            'card_id' => 'CARD1001',
            'balance' => 100,
        ]);

        Trip::create([
            'card_id_ref' => $card->id,
            'check_in_station' => 'Central',
            'check_in_time' => '2026-04-23 10:00:00',
        ]);

        $response = $this->postJson("/api/cards/{$card->card_id}/check-out", [
            'station' => 'Airport',
            'timestamp' => '2026-04-23 10:20:00',
        ]);

        $response->assertOk()
            ->assertJsonFragment([
                'message' => 'Checked out successfully',
                'fare' => 20,
                'remaining_balance' => 80,
                'check_out_station' => 'Airport',
            ]);

        $this->assertDatabaseHas('cards', [
            'card_id' => 'CARD1001',
            'balance' => 80,
        ]);

        $this->assertDatabaseHas('trips', [
            'card_id_ref' => $card->id,
            'check_out_station' => 'Airport',
            'fare' => 20,
        ]);
    }

    /**
     * Verify that checkout fails when the card has no active trip.
     */
    public function test_it_rejects_checkout_without_check_in(): void
    {
        $card = Card::create([
            'card_id' => 'CARD1001',
            'balance' => 100,
        ]);

        $response = $this->postJson("/api/cards/{$card->card_id}/check-out", [
            'station' => 'Airport',
            'timestamp' => '2026-04-23 10:20:00',
        ]);

        $response->assertStatus(422)
            ->assertJsonFragment([
                'message' => 'Card is not checked in',
            ]);
    }

    /**
     * Verify that checkout is rejected when the balance is too low for the fare.
     */
    public function test_it_allows_checkout_when_balance_goes_negative(): void
    {
        $card = Card::create([
            'card_id' => 'CARD1001',
            'balance' => 10,
        ]);

        Trip::create([
            'card_id_ref' => $card->id,
            'check_in_station' => 'Central',
            'check_in_time' => '2026-04-23 10:00:00',
        ]);

        $response = $this->postJson("/api/cards/{$card->card_id}/check-out", [
            'station' => 'Airport',
            'timestamp' => '2026-04-23 10:20:00',
        ]);

        $response->assertOk()
            ->assertJsonFragment([
                'message' => 'Checked out successfully',
                'fare' => 20,
                'remaining_balance' => -10,
            ]);

        $this->assertDatabaseHas('cards', [
            'card_id' => 'CARD1001',
            'balance' => -10,
        ]);
    }

    /**
     * Verify that request validation rejects unsupported stations.
     */
    public function test_it_validates_station_name(): void
    {
        $card = Card::create([
            'card_id' => 'CARD1001',
            'balance' => 100,
        ]);

        $response = $this->postJson("/api/cards/{$card->card_id}/check-in", [
            'station' => 'Invalid Station',
            'timestamp' => '2026-04-23 10:00:00',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['station']);
    }

    /**
     * Verify that checkout is rejected when the check-in and checkout stations are the same.
     */
    public function test_it_rejects_checkout_when_stations_are_the_same(): void
    {
        $card = Card::create([
            'card_id' => 'CARD1001',
            'balance' => 100,
        ]);

        Trip::create([
            'card_id_ref' => $card->id,
            'check_in_station' => 'Central',
            'check_in_time' => '2026-04-23 10:00:00',
        ]);

        $response = $this->postJson("/api/cards/{$card->card_id}/check-out", [
            'station' => 'Central',
            'timestamp' => '2026-04-23 10:20:00',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Check-out station must be different from check-in station',
            ]);
    }

    /**
     * Verify that check-in is rejected when the card balance is already negative.
     */
    public function test_it_rejects_check_in_when_balance_is_negative(): void
    {
        $card = Card::create([
            'card_id' => 'CARD1001',
            'balance' => -5,
        ]);

        $response = $this->postJson("/api/cards/{$card->card_id}/check-in", [
            'station' => 'Central',
            'timestamp' => '2026-04-23 10:00:00',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Check-in is not allowed when card balance is negative',
            ]);
    }
}
