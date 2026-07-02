<?php

namespace App\Http\Requests\Api\V1\Backup;

use App\Enums\BackupFrequency;
use App\Enums\BackupNetwork;
use App\Enums\FileCategory;
use App\Enums\StorageDestination;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBackupPolicyRequest extends FormRequest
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
            'frequency' => ['sometimes', Rule::enum(BackupFrequency::class)],
            'network' => ['sometimes', Rule::enum(BackupNetwork::class)],
            'minimum_battery_percent' => ['sometimes', 'integer', 'between:0,100'],
            'destination' => ['sometimes', Rule::enum(StorageDestination::class)],
            'maximum_file_bytes' => ['sometimes', 'integer', 'min:1'],
            'included_types' => ['sometimes', 'array'],
            'included_types.*' => [Rule::enum(FileCategory::class)],
            'excluded_paths' => ['sometimes', 'array'],
            'excluded_paths.*' => ['string', 'max:1024'],
            'ai_indexing_enabled' => ['sometimes', 'boolean'],
        ];
    }
}
