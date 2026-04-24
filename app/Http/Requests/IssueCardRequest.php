<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IssueCardRequest extends FormRequest
{
    /**
     * Allow all callers for this demo application.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validate the payload used to issue a new card.
     */
    public function rules(): array
    {
        return [
            'card_id' => 'required|string|unique:cards,card_id',
            'balance' => 'nullable|numeric|min:0',
        ];
    }
}
