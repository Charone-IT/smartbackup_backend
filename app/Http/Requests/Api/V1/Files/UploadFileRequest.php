<?php

namespace App\Http\Requests\Api\V1\Files;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UploadFileRequest extends FormRequest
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
        $maxKilobytes = intdiv((int) config('smartbackup.backup.max_file_bytes'), 1024);

        return [
            'file' => ['required', 'file', 'max:'.$maxKilobytes],
            'client_file_id' => ['nullable', 'string', 'max:255'],
            'client_upload_id' => ['required', 'uuid'],
            'relative_path' => ['required', 'string', 'max:4096'],
            'source_modified_at' => ['nullable', 'date'],
            'sha256' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/'],
            'request_ai_indexing' => ['nullable', 'boolean'],
        ];
    }
}
