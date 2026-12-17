<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Ai\Agents\TextAssistant;
use App\Ai\Agents\EmailDataExtractor;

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


    public function rewrite(Request $request)
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'min:10', 'max:20000'],
            'tone' => ['required', 'in:professional,friendly,formal,casual,persuasive'],
        ]);

        $toneInstructions = match ($validated['tone']) {
            'professional' => 'Rewrite in a professional and polished tone.',
            'friendly' => 'Rewrite in a warm, friendly and approachable tone.',
            'formal' => 'Rewrite in a formal and respectful tone.',
            'casual' => 'Rewrite in a relaxed and conversational tone.',
            'persuasive' => 'Rewrite in a convincing and persuasive tone.',
        };

        $prompt = <<<PROMPT
        Rewrite the following text.

        Instructions:
        {$toneInstructions}

        Preserve the original meaning and important information.
        Do not introduce new facts or change the intent.
        Return only the rewritten text.
        Preserve the original formatting where appropriate.
        Use standard Markdown if formatting is needed.
        Do not escape Markdown characters with backslashes.

        Text:
        {$validated['text']}
        PROMPT;

        $response = (new TextAssistant)->prompt(
            $prompt,
            provider: 'groq',
            model: 'openai/gpt-oss-20b',
        );

        return response()->json([
            'rewritten_text' => $response->text,
        ]);
    }


    public function extract(Request $request)
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'min:20', 'max:20000'],
        ]);

        $prompt = <<<PROMPT
        Extract the following information from this email:

        1. name: The name of the sender or person making the request.
        2. date: The date mentioned in the email. Preserve its original format.
        3. request_type: A short description of what the sender is requesting.

        Rules:
        - Extract only information explicitly available in the email.
        - Do not guess or invent information.
        - If a field is missing, return "Not specified".
        - Keep request_type concise.

        Email:
        {$validated['text']}
        PROMPT;

        $response = (new EmailDataExtractor)->prompt(
            $prompt,
            provider: 'groq',
            model: 'openai/gpt-oss-20b',
        );

        return response()->json([
            'extracted_data' => [
                'name' => $response['name'],
                'date' => $response['date'],
                'request_type' => $response['request_type'],
            ],
        ]);
    }
}
