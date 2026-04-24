<?php

namespace App\Http\Requests;

use App\Repositories\ConfigStationRepository as StationRepository;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TravelRequest extends FormRequest
{
    /**
     * Allow all callers for this demo application.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validate station name and travel timestamp.
     */
    public function rules(StationRepository $stationRepository): array
    {
        return [
            'station' => ['required', 'string', Rule::in($stationRepository->all())],
            'timestamp' => 'required|date',
        ];
    }
}
