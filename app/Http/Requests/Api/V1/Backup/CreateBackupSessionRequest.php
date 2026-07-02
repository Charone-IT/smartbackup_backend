<?php

namespace App\Http\Requests\Api\V1\Backup;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CreateBackupSessionRequest extends FormRequest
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
            'client_session_id' => ['required', 'uuid'],
            'started_at' => ['sometimes', 'date'],
            'files_discovered' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
