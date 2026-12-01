<?php

<<<<<<< HEAD
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json(['name' => config('app.name'), 'status' => 'ok']);
});

// Google OAuth needs the session-enabled "web" middleware group.
Route::get('auth/google', [AuthController::class, 'redirectToGoogle']);
Route::get('auth/google/callback', [AuthController::class, 'handleGoogleCallback']);
=======
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

// Debug route to check environment variables
Route::get('/debug/env', function () {
    return response()->json([
        'app_url' => config('app.url'),
        'frontend_url' => env('FRONTEND_URL'),
        'session_domain' => config('session.domain'),
        'session_secure' => config('session.secure'),
        'session_same_site' => config('session.same_site'),
        'google_redirect' => config('services.google.redirect'),
        'google_client_id_set' => ! empty(config('services.google.client_id')),
    ]);
});

// Google OAuth Routes - Explicitly define here for web middleware
Route::get('auth/google', [\App\Http\Controllers\AuthController::class, 'redirectToGoogle']);
Route::get('auth/google/callback', [\App\Http\Controllers\AuthController::class, 'handleGoogleCallback']);
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
