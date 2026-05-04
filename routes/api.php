<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ParticipantController;
use App\Http\Controllers\ChallengeController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ExportController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// ─── Public Auth ────────────────────────────────────────────────────────────
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login',    [AuthController::class, 'login']);

// ─── Participant (authenticated) ─────────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Challenges
    Route::get('/challenges/{qrCode}', [ChallengeController::class, 'getByQr']);
    Route::get('/challenges/{id}/questions', [ChallengeController::class, 'questions']);

    // Attempts (submit answers)
    Route::post('/attempts', [ChallengeController::class, 'submitAttempt']);

    // Leaderboard (public read)
    Route::get('/leaderboard', [LeaderboardController::class, 'index']);
    Route::get('/leaderboard/{challengeId}', [LeaderboardController::class, 'byChallenge']);
});

// ─── Admin (authenticated + admin role) ──────────────────────────────────────
Route::middleware(['auth:sanctum', 'role:admin,vip'])->prefix('admin')->group(function () {

    // Dashboard stats
    Route::get('/dashboard', [AdminController::class, 'dashboard']);

    // Questions management
    Route::get('/questions',         [AdminController::class, 'listQuestions']);
    Route::post('/questions',        [AdminController::class, 'createQuestion']);
    Route::put('/questions/{id}',    [AdminController::class, 'updateQuestion']);
    Route::delete('/questions/{id}', [AdminController::class, 'deleteQuestion']);

    // Challenges management
    Route::get('/challenges',      [AdminController::class, 'listChallenges']);
    Route::post('/challenges',     [AdminController::class, 'createChallenge']);
    Route::delete('/challenges/{id}', [AdminController::class, 'deleteChallenge']);

    // Leaderboard control
    Route::post('/leaderboard/freeze',   [LeaderboardController::class, 'freeze']);
    Route::post('/leaderboard/unfreeze', [LeaderboardController::class, 'unfreeze']);
    Route::post('/leaderboard/reset',    [LeaderboardController::class, 'reset']);

    // Devices
    Route::get('/devices',            [AdminController::class, 'listDevices']);
    Route::patch('/devices/{id}',     [AdminController::class, 'updateDevice']);

    // Audit logs
    Route::get('/audit-logs', [AdminController::class, 'auditLogs']);

    // Role management
    Route::get('/users',              [AdminController::class, 'listUsers']);
    Route::patch('/users/{id}/role',  [AdminController::class, 'updateRole']);

    // Exports
    Route::get('/exports/participants', [ExportController::class, 'participants']);
    Route::get('/exports/results',      [ExportController::class, 'results']);
    Route::get('/exports/leaderboard',  [ExportController::class, 'leaderboard']);
});