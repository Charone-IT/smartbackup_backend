<?php

namespace App\Http\Requests\Api\V1\Account;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

class DeleteAccountRequest extends FormRequest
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
        ];
    }

    private function currentPasswordRule(): ValidationRule
    {
        return new class($this->user()?->password) implements ValidationRule
        {
            public function __construct(private readonly ?string $hashedPassword) {}

            public function validate(string $attribute, mixed $value, Closure $fail): void
            {
                if ($this->hashedPassword === null || ! Hash::check((string) $value, $this->hashedPassword)) {
                    $fail('The provided password is incorrect.');
                }
            }
        };
    }
}
