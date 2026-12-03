<?php

namespace App\Http\Requests\Api\V1\Auth;

use App\Models\OtpCode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required_without:phone', 'nullable', 'string', 'email', 'exists:users,email'],
            'phone' => ['required_without:email', 'nullable', 'string', 'max:30', 'exists:users,phone'],
            'code' => ['required', 'string', 'digits:6'],
            'type' => ['sometimes', 'string', Rule::in([
                OtpCode::TYPE_EMAIL_VERIFICATION,
                OtpCode::TYPE_PHONE_VERIFICATION,
                OtpCode::TYPE_PASSWORD_RESET,
            ])],
        ];
    }
}
