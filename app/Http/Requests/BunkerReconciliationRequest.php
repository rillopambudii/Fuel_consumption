<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BunkerReconciliationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dashboard sudah di belakang middleware auth
    }

    public function rules(): array
    {
        return [
            'tank_start_l'   => ['required', 'numeric', 'min:0', 'max:1000000'],
            'bunker_added_l' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'tank_end_l'     => ['required', 'numeric', 'min:0', 'max:1000000'],
            'note'           => ['nullable', 'string', 'max:191'],
        ];
    }

    public function messages(): array
    {
        return [
            'tank_start_l.required' => 'Isi sounding tangki awal (liter).',
            'tank_end_l.required'   => 'Isi sounding tangki akhir (liter).',
            '*.numeric'             => 'Semua angka diisi dalam liter.',
            '*.min'                 => 'Angka tidak boleh negatif.',
        ];
    }
}
