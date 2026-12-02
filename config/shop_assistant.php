<?php

/*
|--------------------------------------------------------------------------
| Shop assistant (the "Ask anything related to Gifts" bar on the homepage)
|--------------------------------------------------------------------------
|
| Answers customers' shopping questions with an AI model on OpenRouter, the same
| account the Budget Planner uses. It looks products up in the catalogue itself, so
| names and prices always come from the website. With no key or model set, the bar
| simply runs the normal product search.
|
*/

return [
    'base_url' => env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
    'key' => env('OPENROUTER_API_KEY'),
    // A chat model on OpenRouter that supports tool calling; falls back to the Budget Planner's text model
    'model' => env('OPENROUTER_ASSISTANT_MODEL', env('OPENROUTER_TEXT_MODEL')),
    'timeout' => 45,
    // Most model calls per question (each product lookup is one more round)
    'max_rounds' => 4,
    // Earlier questions and answers kept for follow-up questions
    'history_messages' => 8,
    // Questions answered per day across the whole site; after that the bar runs the normal search
    'questions_per_day' => (int) env('OPENROUTER_ASSISTANT_PER_DAY', 300),
];
