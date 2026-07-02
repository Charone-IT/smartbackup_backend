<?php

namespace App\Http\Requests\Api\V1\Account;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class UpdatePasswordRequest extends FormRequest
{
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
            'current_password' => ['required', 'string', $this->currentPasswordRule()],
            'password' => ['required', 'string', 'confirmed', 'different:current_password', Password::defaults()],
        ];
    }

    /**
     * Verify the supplied current password against the authenticated user's
     * hash. Done here rather than via the `current_password` rule because the
     * API is authenticated with the Sanctum token guard.
     */
    private function currentPasswordRule(): ValidationRule
    {
        return new class($this->user()?->password) implements ValidationRule
        {
            public function __construct(private readonly ?string $hashedPassword) {}

            public function validate(string $attribute, mixed $value, \Closure $fail): void
            {
                if ($this->hashedPassword === null || ! Hash::check((string) $value, $this->hashedPassword)) {
                    $fail('The provided password is incorrect.');
                }
            }
        };
    }
}
