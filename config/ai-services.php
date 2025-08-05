<?php

return [
    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'endpoints' => [
            'chat' => 'https://api.openai.com/v1/chat/completions',
            'image' => 'https://api.openai.com/v1/images/generations'
        ],
        'models' => [
            'text' => env('OPENAI_TEXT_MODEL', 'gpt-3.5-turbo'),
            'image' => env('OPENAI_IMAGE_MODEL', 'dall-e-3')
        ],
        'limits' => [
            'max_tokens' => 4000,
            'rate_limit' => 60 // requests per minute
        ]
    ],

    'claude' => [
        'api_key' => env('CLAUDE_API_KEY'),
        'endpoints' => [
            'messages' => 'https://api.anthropic.com/v1/messages'
        ],
        'models' => [
            'text' => env('CLAUDE_MODEL', 'claude-3-sonnet-20240229')
        ],
        'limits' => [
            'max_tokens' => 4000,
            'rate_limit' => 50
        ]
    ],

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'endpoints' => [
            'generate' => 'https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent'
        ],
        'models' => [
            'text' => 'gemini-pro',
            'vision' => 'gemini-pro-vision'
        ],
        'limits' => [
            'rate_limit' => 60
        ]
    ],

    'stability' => [
        'api_key' => env('STABILITY_API_KEY'),
        'endpoints' => [
            'generate' => 'https://api.stability.ai/v1/generation/stable-diffusion-xl-1024-v1-0/text-to-image'
        ],
        'models' => [
            'image' => 'stable-diffusion-xl-1024-v1-0'
        ],
        'limits' => [
            'rate_limit' => 10
        ]
    ],

    'default_service' => env('DEFAULT_AI_SERVICE', 'openai'),

    'features' => [
        'text_generation' => true,
        'image_generation' => true,
        'image_analysis' => true,
        'document_analysis' => true,
        'audio_transcription' => false
    ]
];
