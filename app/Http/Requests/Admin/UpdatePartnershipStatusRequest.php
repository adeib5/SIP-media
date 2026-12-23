<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePartnershipStatusRequest extends FormRequest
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
            'status_kerjasama' => ['required', 'in:pending,berjalan,selesai'],
            'catatan_status' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
