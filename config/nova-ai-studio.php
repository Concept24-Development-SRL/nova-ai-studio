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
    | The shop's AI profile (optional)
    |--------------------------------------------------------------------------
    | When the host application binds `concept24.brand_book` (AI Marketing), the text it gives for a role
    | (texts, translations, images, video) is appended to the prompts of that role. No binding, no text
    | or an error: the prompts are exactly what they are without it. Text roles have no cap by default (`max_chars`
    | null/0 = none); a text over a cap is fitted to whole lines, never dropped. Media roles (images, video) are
    | fitted to `media_max_chars`: generation models take short prompts.
    */
    'brand_profile' => [
        'enabled'         => env('NOVA_AI_STUDIO_BRAND_PROFILE', true),
        'max_chars'       => env('NOVA_AI_STUDIO_BRAND_PROFILE_MAX_CHARS'),
        'media_max_chars' => 1500,
    ],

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

    /*
    |--------------------------------------------------------------------------
    | Video Generation (experimental — OpenRouter Alpha API)
    |--------------------------------------------------------------------------
    */

    'video_generation' => [
        'models' => [
            [
                'id'                   => 'google/veo-3.1',
                'name'                 => 'Google: Veo 3.1',
                'durations'            => [4, 6, 8],
                'resolutions'          => ['720p', '1080p', '4K'],
                'aspect_ratios'        => ['16:9', '9:16'],
                'max_input_references' => 2,
                'supports_audio'       => true,
            ],
            [
                'id'                   => 'bytedance/seedance-1-5-pro',
                'name'                 => 'ByteDance: Seedance 1.5 Pro',
                'durations'            => [4, 5, 6, 7, 8, 9, 10, 11, 12],
                'resolutions'          => ['480p', '720p', '1080p'],
                'aspect_ratios'        => ['16:9', '9:16', '4:3', '3:4', '1:1', '21:9'],
                'max_input_references' => 2,
                'supports_audio'       => true,
            ],
            [
                'id'                   => 'kwaivgi/kling-video-o1',
                'name'                 => 'Kling: Video O1',
                'durations'            => [5, 10],
                'resolutions'          => ['720p'],
                'aspect_ratios'        => ['16:9', '9:16', '1:1'],
                'max_input_references' => 2,
                'supports_audio'       => false,
            ],
            [
                'id'                   => 'alibaba/wan-2.7',
                'name'                 => 'Alibaba: Wan 2.7',
                'durations'            => [5, 10],
                'resolutions'          => ['480p', '720p', '1080p'],
                'aspect_ratios'        => ['16:9', '9:16', '1:1'],
                'max_input_references' => 4,
                'supports_audio'       => true,
            ],
        ],
        'timeout' => 120,
    ],

    /*
    |--------------------------------------------------------------------------
    | Image Generation
    |--------------------------------------------------------------------------
    */

    'image_generation' => [
        'providers'          => ['google', 'openai', 'bytedance-seed'],
        'openai_id_contains' => 'gpt',
        'provider_priority'  => ['google' => 0, 'openai' => 1, 'bytedance-seed' => 2],
        'aspect_ratios'      => [
            '1:1', '2:3', '3:2', '3:4', '4:2', '4:3', '4:5', '5:4',
            '9:16', '16:9', '21:9', '1:4', '4:1', '1:8', '8:1',
        ],
        'sizes' => ['0.5K', '1K', '2K', '4K'],

        'max_source_images' => [
            'default'   => 3,
            'per_model' => [
                'google/gemini-3.1-flash-image-preview' => 10,
            ],
        ],
    ],

];
