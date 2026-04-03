<?php

use Concept24\NovaAiStudio\Http\Controllers\AiStudioController;
use Concept24\NovaAiStudio\Http\Controllers\ChatController;
use Concept24\NovaAiStudio\Http\Controllers\ConversationController;
use Concept24\NovaAiStudio\Http\Controllers\ImageController;
use Concept24\NovaAiStudio\Http\Controllers\LogController;
use Concept24\NovaAiStudio\Http\Controllers\PromptController;
use Concept24\NovaAiStudio\Http\Controllers\TextController;
use Concept24\NovaAiStudio\Http\Controllers\VideoController;
use Concept24\NovaAiStudio\Http\Controllers\VisionController;
use Illuminate\Support\Facades\Route;

// API key status check
Route::get('/status', [AiStudioController::class, 'getStatus']);

// Models & credits
Route::get('/models', [AiStudioController::class, 'getModels']);
Route::get('/image-models', [AiStudioController::class, 'getImageModels']);
Route::get('/vision-models', [AiStudioController::class, 'getVisionModels']);
Route::get('/credits', [AiStudioController::class, 'getCredits']);
Route::get('/video-models', [AiStudioController::class, 'getVideoModels']);

// Text generation & translation
Route::post('/text/generate',   [TextController::class, 'generate']);
Route::post('/text/translate',  [TextController::class, 'translate']);

// Image generation
Route::post('/image/generate', [ImageController::class, 'generate']);

// Vision / image analysis
Route::post('/vision/analyze', [VisionController::class, 'analyze']);

// Video generation (experimental — OpenRouter Alpha)
Route::get('/video/jobs',              [VideoController::class, 'index']);
Route::post('/video/generate',         [VideoController::class, 'generate']);
Route::get('/video/status/{jobId}',    [VideoController::class, 'status']);
Route::get('/video/download/{jobId}',  [VideoController::class, 'download']);
Route::delete('/video/jobs/{jobId}',   [VideoController::class, 'destroy']);
Route::delete('/video/jobs',           [VideoController::class, 'destroyAll']);

// Chat
Route::post('/chat/send',   [ChatController::class, 'send']);
Route::post('/chat/stream', [ChatController::class, 'stream']);

// Conversations (DB-backed chat persistence)
Route::get('/conversations',                    [ConversationController::class, 'index']);
Route::post('/conversations',                   [ConversationController::class, 'store']);
Route::get('/conversations/{id}',               [ConversationController::class, 'show']);
Route::put('/conversations/{id}',               [ConversationController::class, 'update']);
Route::delete('/conversations/{id}',            [ConversationController::class, 'destroy']);
Route::delete('/conversations/{id}/messages',   [ConversationController::class, 'clearMessages']);
Route::post('/conversations/{id}/messages',     [ConversationController::class, 'syncMessages']);

// Prompt templates
Route::get('/prompts',          [PromptController::class, 'index']);
Route::post('/prompts',         [PromptController::class, 'store']);
Route::put('/prompts/{id}',     [PromptController::class, 'update']);
Route::delete('/prompts/{id}',  [PromptController::class, 'destroy']);

// Element Plus CSS — served on demand (not globally loaded)
Route::get('/element-plus.css', function () {
    $path = __DIR__.'/../dist/css/element-plus.css';
    if (! file_exists($path)) { abort(404); }

    return response()->file($path, ['Content-Type' => 'text/css', 'Cache-Control' => 'public, max-age=604800']);
});

// Usage logs (Super Admin only — filtered by Nova middleware)
Route::get('/logs', [LogController::class, 'index']);
