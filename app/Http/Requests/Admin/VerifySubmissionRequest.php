<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class VerifySubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'in:diterima,revisi,ditolak'],
            'catatan_admin' => [
                'nullable',
                'string',
                'max:5000',
                'required_if:status,revisi,ditolak',
            ],
        ];
    }
}
