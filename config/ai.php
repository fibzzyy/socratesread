<?php

return [
    'provider' => env('AI_PROVIDER', 'cascade'),
    'cascade_timeout' => (int) env('AI_CASCADE_TIMEOUT', 12),
    'limits' => [
        'requests_per_day' => (int) env('AI_REQUESTS_PER_DAY', 30),
        'message_characters' => (int) env('AI_MESSAGE_CHARACTERS', 1200),
        'history_turns' => (int) env('AI_HISTORY_TURNS', 6),
        'history_characters' => (int) env('AI_HISTORY_CHARACTERS', 600),
        'passage_characters' => (int) env('AI_PASSAGE_CHARACTERS', 6000),
        'coach_passage_characters' => (int) env('AI_COACH_PASSAGE_CHARACTERS', 12000),
        'essay_max_characters' => (int) env('AI_ESSAY_MAX_CHARACTERS', 2500),
        'max_output_tokens' => (int) env('AI_MAX_OUTPUT_TOKENS', 400),
        'timeout_seconds' => (int) env('AI_TIMEOUT_SECONDS', 30),
        'teacher_heavy_per_day' => (int) env('AI_TEACHER_HEAVY_PER_DAY', 20),
        'teacher_assist_per_day' => (int) env('AI_TEACHER_ASSIST_PER_DAY', 60),
        'diagnostics_cache_minutes' => (int) env('AI_DIAGNOSTICS_CACHE_MINUTES', 15),
    ],
];
