<?php

return [

    /*
    |--------------------------------------------------------------------------
    | OpenRouter API
    |--------------------------------------------------------------------------
    */

    'openrouter_api_key' => env('OPENROUTER_API_KEY'),
    'timeout_text'       => env('OPENROUTER_TIMEOUT_TEXT', 60),
    'timeout_image'      => env('OPENROUTER_TIMEOUT_IMAGE', 180),

    /*
    |--------------------------------------------------------------------------
    | Chat Tab
    |--------------------------------------------------------------------------
    */

    'chat' => [
        'default_model' => env('NOVA_AI_STUDIO_CHAT_MODEL', 'x-ai/grok-4.1-fast'),
        'max_tokens'    => (int) env('NOVA_AI_STUDIO_CHAT_MAX_TOKENS', 4000),
        'history_limit' => (int) env('NOVA_AI_STUDIO_CHAT_HISTORY', 50),
    ],

    /*
    |--------------------------------------------------------------------------
    | Text Generation Models
    |--------------------------------------------------------------------------
    */

    'text_models' => [
        'providers' => ['openai', 'anthropic', 'google', 'x-ai', 'perplexity'],
        'families'  => [
            'openai'     => ['mini', 'standard'],
            'google'     => ['flash-lite-preview', 'flash-preview', 'pro-preview'],
            'anthropic'  => ['sonnet', 'opus', 'haiku'],
            'perplexity' => ['sonar-base', 'sonar-pro', 'sonar-deep-research', 'sonar-pro-search'],
            'x-ai'       => ['grok-fast'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Vision Analysis Models
    |--------------------------------------------------------------------------
    */

    'vision_models' => [
        'providers' => ['google', 'openai', 'x-ai', 'anthropic'],
        'families'  => [
            'google'    => ['gemini-flash-preview'],
            'openai'    => ['gpt-full'],
            'x-ai'      => ['grok-fast'],
            'anthropic' => ['claude-sonnet', 'claude-opus'],
        ],
        'default_model'         => env('OPENROUTER_DEFAULT_VISION_MODEL', 'google/gemini-3-flash-preview'),
        'max_completion_tokens' => (int) env('OPENROUTER_VISION_MAX_TOKENS', 1000),
    ],

    /*
    |--------------------------------------------------------------------------
    | Web Search (OpenRouter Responses API Beta)
    |--------------------------------------------------------------------------
    |
    | Activated per-request when the user toggles web search in the chat UI.
    | engine: null (auto), "native", "exa", "firecrawl", "parallel"
    | max_results: 1-25
    |
    */

    'web_search' => [
        'max_results'     => (int) env('NOVA_AI_WEB_SEARCH_MAX_RESULTS', 5),
        'engine'          => env('NOVA_AI_WEB_SEARCH_ENGINE'),           // null = auto
        'include_domains' => [],
        'exclude_domains' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Image Generation
    |--------------------------------------------------------------------------
    */

    'image_generation' => [
        'providers'          => ['google', 'openai'],
        'openai_id_contains' => 'gpt',
        'provider_priority'  => ['google' => 0, 'openai' => 1],
        'aspect_ratios'      => [
            '1:1', '2:3', '3:2', '3:4', '4:2', '4:3', '4:5', '5:4',
            '9:16', '16:9', '21:9', '1:4', '4:1', '1:8', '8:1',
        ],
        'sizes' => ['0.5K', '1K', '2K', '4K'],
    ],

];
