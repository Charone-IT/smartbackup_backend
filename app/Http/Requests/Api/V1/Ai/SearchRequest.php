<?php

namespace App\Http\Requests\Api\V1\Ai;

use App\Enums\FileCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchRequest extends FormRequest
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
            'query' => ['required', 'string', 'min:1', 'max:1000'],
            'limit' => ['sometimes', 'integer', 'between:1,50'],
            'minimum_match_percentage' => ['sometimes', 'numeric', 'between:0,100'],
            'filters' => ['sometimes', 'array'],
            'filters.categories' => ['sometimes', 'array'],
            'filters.categories.*' => [Rule::enum(FileCategory::class)],
            'filters.mime_types' => ['sometimes', 'array'],
            'filters.mime_types.*' => ['string', 'max:255'],
            'filters.path_prefix' => ['sometimes', 'string', 'max:4096'],
            'filters.modified_after' => ['sometimes', 'date'],
        ];
    }
}
