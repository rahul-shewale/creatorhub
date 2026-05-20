<?php

use App\Http\Controllers\Api\V1\AdminController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ChatController;
use App\Http\Controllers\Api\V1\PostController;
use App\Http\Controllers\Api\V1\ProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // Public auth routes
    Route::prefix('auth')->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login',    [AuthController::class, 'login']);
    });

    // Public routes
    Route::get('creators/{username}', [ProfileController::class, 'creatorPage']);
    Route::get('feed',                [PostController::class, 'index']);
    Route::get('posts/{slug}',        [PostController::class, 'show']);

    // Protected routes
    Route::middleware('auth:sanctum')->group(function () {

        // Auth
        Route::prefix('auth')->group(function () {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::get('me',      [AuthController::class, 'me']);
        });

        // Profile
        Route::prefix('profile')->group(function () {
            Route::get('/',    [ProfileController::class, 'show']);
            Route::post('/',   [ProfileController::class, 'update']);
            Route::delete('/', [ProfileController::class, 'destroy']);
        });

        // Posts
        Route::prefix('posts')->group(function () {
            Route::get('my',           [PostController::class, 'myPosts']);
            Route::post('/',           [PostController::class, 'store']);
            Route::post('{post}',      [PostController::class, 'update']);
            Route::delete('{post}',    [PostController::class, 'destroy']);
            Route::post('{post}/like', [PostController::class, 'toggleLike']);
        });

        // Chat
        Route::prefix('chat')->group(function () {
            Route::get('conversations',                              [ChatController::class, 'conversations']);
            Route::get('conversations/{user}/find',                  [ChatController::class, 'findOrCreateConversation']);
            Route::get('conversations/{conversation}/messages',      [ChatController::class, 'messages']);
            Route::post('conversations/{conversation}/messages',     [ChatController::class, 'sendMessage']);
            Route::post('conversations/{conversation}/typing',       [ChatController::class, 'typing']);
        });

        // Admin routes
        Route::prefix('admin')->group(function () {
            Route::get('analytics',            [AdminController::class, 'analytics']);
            Route::get('users',                [AdminController::class, 'users']);
            Route::post('users/{user}/ban',    [AdminController::class, 'banUser']);
            Route::post('users/{user}/unban',  [AdminController::class, 'unbanUser']);
            Route::post('users/{user}/role',   [AdminController::class, 'assignRole']);
            Route::get('roles',                [AdminController::class, 'roles']);
        });

    });

});