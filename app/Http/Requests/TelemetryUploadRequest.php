<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TelemetryUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Sesuaikan dengan policy/auth aplikasi Anda.
        return true;
    }

    public function rules(): array
    {
        $maxKb = (int) config('fuel.upload.max_kb', 8192);

        return [
            'file' => [
                'required',
                'file',
                'mimes:xlsx,xls',
                'mimetypes:application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,application/octet-stream',
                "max:$maxKb",
            ],
            'vessel_name' => ['nullable', 'string', 'max:80'],
            'recorded_on' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Pilih file Excel terlebih dahulu.',
            'file.mimes'    => 'Format harus .xlsx atau .xls.',
            'file.max'      => 'Ukuran file melebihi batas yang diizinkan.',
        ];
    }
}
