<?php

namespace App\Http\Requests\Guest;

use Illuminate\Foundation\Http\FormRequest;

class StartQrSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'qr_secret_token' => ['required', 'string', 'size:64'],
            'guest_name' => ['nullable', 'string', 'max:150'],
            'guest_phone' => ['nullable', 'string', 'max:30'],
            'language' => ['nullable', 'string', 'max:10'],
        ];
    }
}
