<?php

namespace Concept24\NovaAiStudio\Http\Controllers;

use Concept24\NovaAiStudio\Models\AiStudioLog;
use Concept24\NovaAiStudio\Support\BrandProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TextController extends AiStudioController
{
    /**
     * Generate text using OpenRouter based on a template.
     * Standalone version — no product resource context.
     */
    public function generate(Request $request): JsonResponse
    {
        set_time_limit(0);
        $allowedTemplates = [
            'general', 'seo_meta_title', 'seo_meta_description',
            'social_media_post', 'button_name', 'article_title', 'article_content',
        ];

        $template = $request->input('template', 'general');
        if (! in_array($template, $allowedTemplates)) {
            return response()->json(['success' => false, 'message' => 'Invalid template'], 422);
        }

        $allowedModels = $this->getAllowedModelIds();
        $model         = $request->input('model', '');
        if (! in_array($model, $allowedModels)) {
            return response()->json(['success' => false, 'message' => 'Invalid model'], 422);
        }

        $prompt = mb_substr(strip_tags($request->input('prompt', '')), 0, 1000);
        if (empty($prompt)) {
            return response()->json(['success' => false, 'message' => 'Prompt is required'], 422);
        }

        $style       = mb_substr(strip_tags($request->input('style', 'stil neutru, formal')), 0, 200);
        $addSiteName = $request->boolean('add_site_name', false);

        $templateConfigs = [
            'general' => [
                'system' => 'Ești un copywriter profesionist. Scrie în limba română. Răspunde doar cu textul cerut, fără explicații, fără ghilimele. Asigură-te că textul se termină cu o propoziție completă.',
                'user'   => "Generează un text în stil {$style} pentru: {$prompt}.",
            ],
            'seo_meta_title' => [
                'system' => 'Ești specialist SEO. Scrie în română. Generează un meta title de MAXIM 60 de caractere, cu keyword principal, atractiv, descriptiv. Un singur titlu, fără ghilimele.',
                'user'   => "Meta title SEO pentru: {$prompt}.",
            ],
            'seo_meta_description' => [
                'system' => 'Ești specialist SEO. Scrie în română. Generează o meta description de MAXIM 155 de caractere, cu keyword, cu call-to-action subtil. O singură propoziție, fără ghilimele.',
                'user'   => "Meta description SEO pentru: {$prompt}.",
            ],
            'social_media_post' => [
                'system' => 'Ești specialist social media. Scrie în română. Postarea trebuie să fie captivantă, cu hashtag-uri și call-to-action. Poți folosi emoji moderat. Asigură-te că textul se termină cu o propoziție completă.',
                'user'   => "Post social media în stil {$style} despre: {$prompt}.",
            ],
            'button_name' => [
                'system' => 'Ești UX copywriter. Scrie în română. Generează o denumire scurtă pentru buton (maxim 4 cuvinte, ideal 2). Verb la imperativ, orientat spre acțiune. O singură variantă, fără ghilimele.',
                'user'   => "Denumire buton stil {$style} pentru: {$prompt}.",
            ],
            'article_title' => [
                'system' => 'Ești editor de conținut. Scrie în română. Titlu captivant, maxim 80 de caractere. Un singur titlu, fără ghilimele.',
                'user'   => "Titlu articol stil {$style} despre: {$prompt}.",
            ],
            'article_content' => [
                'system' => 'Ești jurnalist și copywriter. Scrie în română. Articol structurat cu paragrafe clare. Poți folosi titluri intermediare. Tonul conform stilului cerut. Asigură-te că articolul se termină cu o concluzie completă.',
                'user'   => "Articol stil {$style} despre: {$prompt}.",
            ],
        ];

        $messages  = [
            ['role' => 'system', 'content' => BrandProfile::appendTo($templateConfigs[$template]['system'], BrandProfile::TEXTS)],
            ['role' => 'user',   'content' => $templateConfigs[$template]['user']],
        ];
        $maxTokens   = min((int) ($request->input('max_tokens', 500)), 2000);
        $temperature = max(0.0, min(2.0, (float) $request->input('temperature', 0.7)));

        $payload = [
            'model'       => $model,
            'messages'    => $messages,
            'temperature' => $temperature,
        ];

        if ($maxTokens > 0) {
            $payload['max_completion_tokens'] = $maxTokens;
        }

        try {
            $response = Http::withToken(config('nova-ai-studio.openrouter_api_key'))
                ->timeout(config('nova-ai-studio.timeout_text', 30))
                ->post('https://openrouter.ai/api/v1/chat/completions', $payload);

            if (! $response->successful()) {
                throw new \RuntimeException('OpenRouter API request failed: '.$response->status());
            }

            $text = trim($response->json('choices.0.message.content', ''));

            // Fallback: some models put content elsewhere
            if (empty($text)) {
                $text = trim($response->json('choices.0.message.reasoning', ''));
            }

            $cost = $this->extractCost($response);

            if (empty($text)) {
                $errorMsg = $response->json('error.message')
                    ?? $response->json('choices.0.message.refusal')
                    ?? 'Modelul nu a returnat niciun text. Încearcă un model diferit.';

                Log::warning('nova-ai-studio text empty', [
                    'model'   => $model,
                    'status'  => $response->status(),
                    'content' => $response->json('choices.0.message'),
                ]);

                return response()->json(['success' => false, 'message' => $errorMsg, 'text' => '']);
            }

            if ($addSiteName && $template === 'seo_meta_title' && ! empty($text)) {
                $siteName = config('app.name');
                $suffix   = ' | '.$siteName;
                $maxLen   = 60 - mb_strlen($suffix);
                $text     = mb_substr($text, 0, max(0, $maxLen)).$suffix;
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'text'    => '',
            ]);
        }

        $this->logUsage(AiStudioLog::ACTION_TEXT_GENERATION, $model, $cost ?? null);
        $this->invalidateCreditsCache();

        return response()->json([
            'success' => true,
            'message' => 'Textul a fost generat cu succes.',
            'text'    => $text,
            'cost'    => $cost ?? null,
        ]);
    }

    /**
     * Translate text to a single target language using OpenRouter.
     */
    public function translate(Request $request): JsonResponse
    {
        $allowedLangs = ['ro', 'en', 'de', 'fr', 'es', 'it', 'hu', 'bg', 'pl', 'cs', 'nl', 'pt', 'ru', 'tr', 'ar', 'zh', 'ja', 'ko'];

        $model      = $request->input('model', '');
        $targetLang = $request->input('target_lang', 'en');

        $allowedModels = $this->getAllowedModelIds();
        if (! in_array($model, $allowedModels)) {
            return response()->json(['success' => false, 'message' => 'Invalid model'], 422);
        }

        if (! in_array($targetLang, $allowedLangs)) {
            return response()->json(['success' => false, 'message' => 'Invalid target language'], 422);
        }

        $text = mb_substr(strip_tags($request->input('text', '')), 0, 5000);
        if (empty($text)) {
            return response()->json(['success' => false, 'message' => 'Text is required'], 422);
        }

        try {
            $response = Http::withToken(config('nova-ai-studio.openrouter_api_key'))
                ->timeout(config('nova-ai-studio.timeout_text', 60))
                ->post('https://openrouter.ai/api/v1/chat/completions', [
                    'model'                 => $model,
                    'messages'              => [
                        ['role' => 'system', 'content' => BrandProfile::appendTo("You are a professional translator. Translate the following text to {$targetLang}. Return only the translated text, no explanations.", BrandProfile::TRANSLATIONS)],
                        ['role' => 'user',   'content' => $text],
                    ],
                    'temperature'           => 0.1,
                    'max_completion_tokens' => 2000,
                ]);

            if (! $response->successful()) {
                throw new \RuntimeException('OpenRouter API request failed: '.$response->status());
            }

            $translated = trim($response->json('choices.0.message.content', ''));
            $cost       = $this->extractCost($response);

            if (empty($translated)) {
                throw new \RuntimeException('Modelul nu a returnat niciun răspuns.');
            }
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }

        $this->logUsage(AiStudioLog::ACTION_TEXT_TRANSLATION, $model, $cost ?? null);
        $this->invalidateCreditsCache();

        return response()->json([
            'success' => true,
            'text'    => $translated,
            'cost'    => $cost ?? null,
        ]);
    }
}
