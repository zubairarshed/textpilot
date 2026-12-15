<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Ai\Agents\TextAssistant;

class TextSummaryController extends Controller
{
    public function summarize(Request $request)
    {
        // 1. Validate the incoming request
        $validated = $request->validate([
            'text' => ['required', 'string', 'min:20', 'max:20000'],
            'style' => ['required', 'in:short,detailed,bullets'],
        ]);

        // 2. Determine the summary instructions
        $styleInstructions = match ($validated['style']) {
            'short' => 'Create a short summary in 2-3 sentences.',
            'detailed' => 'Write a detailed summary as several paragraphs of prose. Use full sentences and cover the material thoroughly.',
            'bullets' => 'Summarize the content using clear bullet points.',
        };

        // 3. Build the prompt
        $prompt = <<<PROMPT
        Summarize the following text.

        Instructions:
        {$styleInstructions}

        Follow that structure exactly. Do not escape Markdown characters with backslashes.

        Text:
        {$validated['text']}
        PROMPT;

        // 4. Send the prompt to Groq through our agent
        $response = (new TextAssistant)->prompt(
            $prompt,
            provider: 'groq',
            model: 'openai/gpt-oss-20b',
        );

        // 5. Return the generated summary
        return response()->json([
            'summary' => $response->text,
        ]);
    }
}
