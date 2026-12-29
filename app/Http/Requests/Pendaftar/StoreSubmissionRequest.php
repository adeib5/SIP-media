<?php

namespace App\Http\Requests\Pendaftar;

use Illuminate\Foundation\Http\FormRequest;

class StoreSubmissionRequest extends FormRequest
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
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'tahun_anggaran' => ['required', 'integer', 'between:2000,2100'],
            'documents' => ['required', 'array', 'min:1'],
            'documents.*' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'not_applicable' => ['sometimes', 'array'],
            'not_applicable.*' => ['boolean'],
            'not_applicable_reasons' => ['sometimes', 'array'],
            'not_applicable_reasons.*' => ['required', 'string', 'max:1000'],
        ];
    }
}
