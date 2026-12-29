<?php

return [
    'chat_timeout' => (int) env('AI_CHAT_TIMEOUT', 60),
    'models_timeout' => (int) env('AI_MODELS_TIMEOUT', 15),
    'history_limit' => (int) env('AI_HISTORY_LIMIT', 10),
    'snapshot_max_chars' => (int) env('AI_SNAPSHOT_MAX_CHARS', 40000),
    'max_tokens' => env('AI_MAX_TOKENS') !== null ? (int) env('AI_MAX_TOKENS') : null,
    'default_temperature' => 0.20,
    'include_phone' => (bool) env('AI_INCLUDE_PHONE', false),
    'topic_guard' => (bool) env('AI_TOPIC_GUARD', true),
    'ca_bundle' => env('AI_CA_BUNDLE'),
];
