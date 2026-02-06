<?php

use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// All routes start with /api, so we don't need to specify it here
Route::apiResource('users', UserController::class);
Route::post('users/{user}/send-welcome-emails', [UserController::class, 'sendEmails']);