<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class RequirementMasterDataRequest extends FormRequest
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
            'category_id' => ['sometimes', 'nullable', 'integer', 'exists:categories,id'],
            'nama_dokumen' => ['required', 'string', 'max:255'],
            'tipe' => ['sometimes', 'string', 'in:umum,khusus'],
            'is_wajib' => ['sometimes', 'boolean'],
            'bisa_tidak_berlaku' => ['sometimes', 'boolean'],
            'versi' => ['sometimes', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
