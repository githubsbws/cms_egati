<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Changing your own password needs the current password first (FR-AUTH-05). Same strength rule as the user edit form.
 */
class UpdateProfilePasswordRequest extends FormRequest
{
    /**
     * Errors go to their own bag so they show under the password form only.
     */
    protected $errorBag = 'password';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'confirmed', 'different:current_password', Password::min(12)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.current_password' => __('admin/profile.current_password_wrong'),
            'password.different' => __('admin/profile.password_same_as_current'),
        ];
    }
}
