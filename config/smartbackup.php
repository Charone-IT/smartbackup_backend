<?php

return [
    'api' => [
        'version' => 'v1',
    ],

    'admin' => [
        'email' => env('ADMIN_EMAIL', 'admin@smartbackup.com'),
        'password' => env('ADMIN_PASSWORD', 'admin@smartbackup'),
    ],

    'backup' => [
        'max_file_bytes' => (int) env('BACKUP_MAX_FILE_BYTES', 524_288_000),
    ],

    'ai' => [
        'enabled' => (bool) env('AI_ENABLED', true),
        'provider' => env('AI_PROVIDER', 'gemini'),
        // gemini-2.5-flash is retired for new API projects; gemini-2.0-flash is
        // the current, broadly-available multimodal model (documents + vision).
        'description_model' => env('AI_DESCRIPTION_MODEL', 'gemini-2.0-flash'),
        'embedding_model' => env('AI_EMBEDDING_MODEL', 'gemini-embedding-001'),
        'embedding_dimensions' => (int) env('AI_EMBEDDING_DIMENSIONS', 1536),
        'database_vector_dimensions' => (int) env(
            'AI_DATABASE_VECTOR_DIMENSIONS',
            env('AI_EMBEDDING_DIMENSIONS', 1536),
        ),
        'max_file_bytes' => (int) env('AI_MAX_FILE_BYTES', 10_485_760),
        'max_extracted_characters' => (int) env('AI_MAX_EXTRACTED_CHARACTERS', 100_000),
        'chunk' => [
            'max_characters' => (int) env('AI_CHUNK_MAX_CHARACTERS', 800),
            'max_count' => (int) env('AI_CHUNK_MAX_COUNT', 10),
        ],
        'gemini' => [
            'api_key' => env('GEMINI_API_KEY'),
            'base_url' => rtrim((string) env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'), '/'),
        ],
        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'base_url' => rtrim((string) env('OPENAI_BASE_URL', 'https://api.openai.com/v1'), '/'),
        ],
        'search' => [
            'minimum_score' => (float) env('AI_SEARCH_MIN_SCORE', 0.35),
            'semantic_weight' => (float) env('AI_SEARCH_SEMANTIC_WEIGHT', 0.85),
            'lexical_weight' => (float) env('AI_SEARCH_LEXICAL_WEIGHT', 0.15),
        ],
        'provider_timeout_seconds' => (int) env('AI_PROVIDER_TIMEOUT_SECONDS', 30),
        'provider_max_attempts' => (int) env('AI_PROVIDER_MAX_ATTEMPTS', 3),
        'supported_mime_types' => [
            'text/plain',
            'text/markdown',
            'application/pdf',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'text/csv',
            'application/csv',
            'application/json',
            // Images are indexed via the vision path (see FileIndexingService).
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/gif',
            'image/heic',
            'image/heif',
        ],

        // Images are described by a vision model instead of text extraction.
        // Vision inputs are often larger than documents, so allow a bigger cap.
        'image_max_file_bytes' => (int) env('AI_IMAGE_MAX_FILE_BYTES', 20_971_520),
    ],
];
