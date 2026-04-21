<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\GoogleAuthController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

/*
|--------------------------------------------------------------------------
| Public Routes (No Authentication Required)
|--------------------------------------------------------------------------
*/

// Google OAuth Routes
Route::prefix('auth/google')->group(function () {
    // Get Google OAuth URL (optional - frontend can construct this)
    Route::get('/redirect', [GoogleAuthController::class, 'redirect']);
    
    // Handle OAuth callback with authorization code
    Route::post('/callback', [GoogleAuthController::class, 'handleCallback']);
});

/*
|--------------------------------------------------------------------------
| Protected Routes (Authentication Required)
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {
    
    // Auth Routes
    Route::prefix('auth')->group(function () {
        // Get authenticated user
        Route::get('/user', [GoogleAuthController::class, 'user']);
        
        // Logout (revoke current token)
        Route::post('/logout', [GoogleAuthController::class, 'logout']);
        
        // Logout from all devices (revoke all tokens)
        Route::post('/logout-all', [GoogleAuthController::class, 'logoutAll']);
    });

    // Example Protected API Routes
    Route::prefix('profile')->group(function () {
        // Get user profile
        Route::get('/', function (Request $request) {
            return response()->json([
                'success' => true,
                'data' => [
                    'user' => $request->user(),
                    'message' => 'This is a protected route',
                ],
            ]);
        });

        // Update user profile
        Route::put('/', function (Request $request) {
            $request->validate([
                'name' => 'sometimes|string|max:255',
            ]);

            $user = $request->user();
            
            if ($request->has('name')) {
                $user->name = $request->input('name');
                $user->save();
            }

            return response()->json([
                'success' => true,
                'message' => 'Profile updated successfully',
                'data' => $user,
            ]);
        });
    });

    // Example: Orders API
    Route::prefix('orders')->group(function () {
        Route::get('/', function (Request $request) {
            return response()->json([
                'success' => true,
                'data' => [
                    'orders' => [
                        [
                            'id' => 1,
                            'product' => 'Laravel Course',
                            'amount' => 99.99,
                            'status' => 'completed',
                        ],
                        [
                            'id' => 2,
                            'product' => 'React Course',
                            'amount' => 79.99,
                            'status' => 'pending',
                        ],
                    ],
                    'user_id' => $request->user()->id,
                ],
            ]);
        });
    });
});

// Health check endpoint
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'timestamp' => now()->toIso8601String(),
    ]);
});
