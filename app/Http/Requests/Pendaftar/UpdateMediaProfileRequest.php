<?php

namespace App\Http\Requests\Pendaftar;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMediaProfileRequest extends FormRequest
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
            'nama_perusahaan' => ['sometimes', 'required', 'string', 'max:255'],
            'nama_media' => ['sometimes', 'required', 'string', 'max:255'],
            'alamat' => ['sometimes', 'required', 'string'],
            'nama_direktur' => ['sometimes', 'required', 'string', 'max:255'],
            'nama_pic' => ['sometimes', 'required', 'string', 'max:255'],
            'kontak_pic' => ['sometimes', 'required', 'string', 'max:255'],
            'nib' => ['sometimes', 'nullable', 'string', 'max:255'],
            'kbli' => ['sometimes', 'nullable', 'string', 'max:255'],
            'npwp' => ['sometimes', 'nullable', 'string', 'max:255'],
            'website_url' => ['sometimes', 'nullable', 'url', 'max:255'],
        ];
    }
}
