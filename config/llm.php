<?php

return [
    'chat_model' => env('LLM_CHAT_MODEL', 'qwen2.5-coder:7b'),
    'system_prompt_path' => resource_path(env('LLM_SYSTEM_PROMPT', 'prompts/system_teller.txt')),
    'document_path' => resource_path(env('LLM_DOCUMENT', 'prompts/dokumen_transfer.txt')),
    'options' => [
        'temperature' => (float) env('LLM_TEMPERATURE', 0.0),
        'top_p' => (float) env('LLM_TOP_P', 0.9),
        'num_ctx' => (int) env('LLM_NUM_CTX', 4096),
        'max_tokens' => env('LLM_MAX_TOKENS'),
    ],
];
