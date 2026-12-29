<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterMediaRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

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
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'email_otp' => config('auth.registration_email_otp_required')
                ? ['required', 'digits:6']
                : ['nullable', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'media' => ['required', 'string', Rule::in(array_keys(config('media_portals.portals')))],
            'nama_perusahaan' => ['required', 'string', 'max:255'],
            'nama_media' => ['required', 'string', 'max:255'],
            'alamat' => ['required', 'string'],
            'nama_direktur' => ['required', 'string', 'max:255'],
            'nama_pic' => ['required', 'string', 'max:255'],
            'kontak_pic' => ['required', 'string', 'max:255'],
            'nib' => ['nullable', 'string', 'max:255'],
            'kbli' => ['nullable', 'string', 'max:255'],
            'npwp' => ['nullable', 'string', 'max:255'],
            'website_url' => ['nullable', 'url', 'max:255'],
        ];
    }
}
