<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AI Chat Configuration
    |--------------------------------------------------------------------------
    |
    | Supported providers: gemini, openai, claude, groq, openrouter.
    | Set AI_BASE_URL to override the provider default endpoint if needed.
    |
    */

    'provider' => env('AI_PROVIDER', 'gemini'),

    'api_key' => env('AI_API_KEY'),

    'model' => env('AI_MODEL', 'gemini-2.5-flash'),

    'base_url' => env('AI_BASE_URL'),

    'history_limit' => (int) env('AI_HISTORY_LIMIT', 5),

    'timeout' => (int) env('AI_TIMEOUT', 30),

    'providers' => [
        'gemini' => [
            'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
            'default_model' => 'gemini-2.5-flash',
        ],
        'openai' => [
            'base_url' => 'https://api.openai.com/v1',
            'default_model' => 'gpt-4o-mini',
        ],
        'claude' => [
            'base_url' => 'https://api.anthropic.com/v1',
            'default_model' => 'claude-haiku-4-5',
        ],
        'groq' => [
            'base_url' => 'https://api.groq.com/openai/v1',
            'default_model' => 'llama-3.3-70b-versatile',
        ],
        'openrouter' => [
            'base_url' => 'https://openrouter.ai/api/v1',
            'default_model' => 'openrouter/free',
        ],
    ],
];
