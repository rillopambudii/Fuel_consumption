<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AssumptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'engine_count' => ['required', 'integer', 'min:1', 'max:8'],
            'engine_hp'    => ['required', 'integer', 'min:10', 'max:8000'],
            'rated_rpm'    => ['required', 'integer', 'min:500', 'max:6000'],
            'idle_rpm'     => ['required', 'integer', 'min:0', 'max:3000'],
            'bsfc_k'       => ['required', 'numeric', 'min:0.05', 'max:0.6'],
            'fuel_price'   => ['required', 'integer', 'min:0', 'max:1000000'],
        ];
    }
}
