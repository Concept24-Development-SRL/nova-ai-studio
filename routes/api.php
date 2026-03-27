<?php

use Concept24\NovaAiStudio\Http\Controllers\AiStudioController;
use Concept24\NovaAiStudio\Http\Controllers\ChatController;
use Concept24\NovaAiStudio\Http\Controllers\ImageController;
use Concept24\NovaAiStudio\Http\Controllers\TextController;
use Concept24\NovaAiStudio\Http\Controllers\VisionController;
use Illuminate\Support\Facades\Route;

// Models & credits
Route::get('/models', [AiStudioController::class, 'getModels']);
Route::get('/image-models', [AiStudioController::class, 'getImageModels']);
Route::get('/vision-models', [AiStudioController::class, 'getVisionModels']);
Route::get('/credits', [AiStudioController::class, 'getCredits']);

// Text generation
Route::post('/text/generate', [TextController::class, 'generate']);

// Image generation
Route::post('/image/generate', [ImageController::class, 'generate']);

// Vision / image analysis
Route::post('/vision/analyze', [VisionController::class, 'analyze']);

// Chat
Route::post('/chat/send', [ChatController::class, 'send']);
Route::post('/chat/stream', [ChatController::class, 'stream']);
