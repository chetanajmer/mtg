<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\ShopAssistant;
use Illuminate\Http\Request;

/** The homepage's "Ask anything related to Gifts" bar. */
class ShopAssistantController extends Controller
{
    public function ask(Request $request, ShopAssistant $assistant)
    {
        $data = $request->validate([
            'question' => 'required|string|max:500',
            'new' => 'nullable|boolean',
        ]);
        $question = trim(preg_replace('/\s+/u', ' ', $data['question']));

        // Earlier questions and answers in this browser session, as plain text, for follow-up questions
        if ($request->boolean('new')) {
            $request->session()->forget('shop_assistant');
        }
        $history = $request->session()->get('shop_assistant', []);

        $reply = $assistant->ask($question, $history);
        if ($reply === null) {
            // Not set up, over today's limit, or the AI failed: the page runs the normal product search instead
            return response()->json(['ok' => false, 'search_url' => route('home.search', ['q' => mb_substr($question, 0, 100)])]);
        }

        $history[] = ['role' => 'user', 'content' => $question];
        $history[] = ['role' => 'assistant', 'content' => $reply['answer']];
        $request->session()->put('shop_assistant', array_slice($history, -(int) config('shop_assistant.history_messages')));

        return response()->json([
            'ok' => true,
            'answer' => $reply['answer'],
            'products' => $reply['products'],
            'search_url' => route('home.search', ['q' => mb_substr($question, 0, 100)]),
        ]);
    }
}
