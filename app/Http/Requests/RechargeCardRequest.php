<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RechargeCardRequest extends FormRequest
{
    /**
     * Allow all callers for this demo application.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validate the recharge amount.
     */
    public function rules(): array
    {
        return [
            'amount' => 'required|numeric|gt:0',
        ];
    }
}
