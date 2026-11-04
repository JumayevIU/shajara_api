<?php

use App\Http\Controllers\PersonController;
use App\Http\Controllers\TelegramWebhookController;
use App\Http\Controllers\TreeController;
use App\Http\Middleware\TelegramAuth;
use Illuminate\Support\Facades\Route;

// Bot webhook — Telegram'ning o'zi chaqiradi (secret token bilan himoyalangan)
Route::post('/telegram/webhook', [TelegramWebhookController::class, 'handle']);

// Admin panel (X-Admin-Key bilan)
Route::middleware([\App\Http\Middleware\AdminAuth::class])->prefix('admin')->group(function () {
    Route::get('/overview', [\App\Http\Controllers\AdminController::class, 'overview']);
    Route::get('/users', [\App\Http\Controllers\AdminController::class, 'users']);
    Route::get('/trees', [\App\Http\Controllers\AdminController::class, 'trees']);
    Route::get('/trees/{id}/state', [\App\Http\Controllers\AdminController::class, 'treeState']);
    Route::post('/message', [\App\Http\Controllers\AdminController::class, 'message']);
    Route::post('/broadcast', [\App\Http\Controllers\AdminController::class, 'broadcast']);
});

// Mobil ilova autentifikatsiyasi (ochiq, throttle bilan)
Route::post('/auth/request', [\App\Http\Controllers\AuthController::class, 'request'])
    ->middleware('throttle:20,1');
Route::get('/auth/token', [\App\Http\Controllers\AuthController::class, 'token'])
    ->middleware('throttle:60,1');

Route::middleware([TelegramAuth::class])->group(function () {
    // Profil va moslik (API v2)
    Route::get('/me', [\App\Http\Controllers\MeController::class, 'show']);
    Route::put('/me', [\App\Http\Controllers\MeController::class, 'update']);
    Route::get('/me/matches', [\App\Http\Controllers\MeController::class, 'matches']);

    // Qo'shilish so'rovlari (API v2)
    Route::post('/join-requests', [\App\Http\Controllers\JoinRequestController::class, 'store']);
    Route::delete('/join-requests/{id}', [\App\Http\Controllers\JoinRequestController::class, 'destroy']);
    Route::post('/join-requests/{id}/approve', [\App\Http\Controllers\JoinRequestController::class, 'approve']);
    Route::post('/join-requests/{id}/reject', [\App\Http\Controllers\JoinRequestController::class, 'reject']);

    Route::get('/state', [TreeController::class, 'state']);
    Route::post('/tree', [TreeController::class, 'store']);
    Route::post('/tree/join', [TreeController::class, 'join']);
    Route::patch('/tree/members/{id}', [TreeController::class, 'updateMember']);
    Route::delete('/tree/members/{id}', [TreeController::class, 'removeMember']);
    Route::post('/tree/leave', [TreeController::class, 'leave']);
    Route::post('/tree/rotate-code', [TreeController::class, 'rotateCode']);
    Route::get('/invites/{code}', [TreeController::class, 'invitePreview']);

    Route::post('/persons', [PersonController::class, 'store']);
    Route::post('/persons/{id}/link', [PersonController::class, 'link']);
    Route::patch('/persons/{id}', [PersonController::class, 'update']);
    Route::delete('/persons/{id}', [PersonController::class, 'destroy']);
    Route::post('/persons/{id}/claim', [PersonController::class, 'claim']);
    Route::post('/persons/{id}/photos', [PersonController::class, 'addPhoto']);
    Route::delete('/photos/{id}', [PersonController::class, 'deletePhoto']);
    Route::post('/export', [\App\Http\Controllers\ExportController::class, 'store']);
});
