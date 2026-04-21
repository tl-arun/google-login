<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\GoogleOAuthService;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Exception;

/**
 * Google OAuth Authentication Controller
 * 
 * Handles Google OAuth 2.0 authentication flow:
 * 1. Redirect to Google (optional, can be done from frontend)
 * 2. Handle callback with authorization code
 * 3. Exchange code for tokens
 * 4. Validate tokens
 * 5. Create/update user
 * 6. Issue application token
 */
class GoogleAuthController extends Controller
{
    private GoogleOAuthService $googleService;

    public function __construct(GoogleOAuthService $googleService)
    {
        $this->googleService = $googleService;
    }

    /**
     * Generate Google OAuth URL (optional endpoint)
     * Frontend can also construct this URL directly
     * 
     * GET /api/auth/google/redirect
     * 
     * @return JsonResponse
     */
    public function redirect(): JsonResponse
    {
        $state = Str::random(40);
        
        // In production, store state in session or cache for validation
        // session(['google_oauth_state' => $state]);

        $params = http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => config('services.google.redirect_uri'),
            'response_type' => 'code',
            'scope' => implode(' ', config('services.google.scopes')),
            'state' => $state,
            'access_type' => 'offline', // Request refresh token
            'prompt' => 'consent', // Force consent screen to ensure refresh token
        ]);

        $authUrl = config('services.google.auth_uri') . '?' . $params;

        return response()->json([
            'url' => $authUrl,
            'state' => $state,
        ]);
    }

    /**
     * Handle OAuth callback with authorization code
     * 
     * POST /api/auth/google/callback
     * Body: { "code": "4/0AX4XfWh..." }
     * 
     * Flow:
     * 1. Receive authorization code from frontend
     * 2. Exchange code for tokens (access_token, id_token, refresh_token)
     * 3. Validate id_token (JWT verification)
     * 4. Extract user information
     * 5. Create or update user in database
     * 6. Generate application token (Sanctum)
     * 7. Return token to frontend
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function handleCallback(Request $request): JsonResponse
    {
        try {
            // Validate request
            $request->validate([
                'code' => 'required|string',
            ]);

            $code = $request->input('code');

            Log::info('OAuth callback received', [
                'code_length' => strlen($code),
                'ip' => $request->ip(),
            ]);

            // Step 1: Exchange authorization code for tokens
            $tokens = $this->googleService->exchangeCodeForTokens($code);

            /*
             * Token Response Structure:
             * {
             *   "access_token": "ya29.a0AfH6SMBx...",  // Access Google APIs
             *   "expires_in": 3599,                     // 1 hour
             *   "token_type": "Bearer",
             *   "scope": "openid email profile",
             *   "id_token": "eyJhbGciOiJSUzI1NiIs...", // JWT with user info
             *   "refresh_token": "1//0gHXKp..."        // Long-lived token (optional)
             * }
             */

            // Step 2: Validate and decode ID token
            $idTokenPayload = $this->googleService->validateIdToken($tokens['id_token']);

            /*
             * ID Token Payload:
             * {
             *   "iss": "https://accounts.google.com",
             *   "azp": "client_id",
             *   "aud": "client_id",
             *   "sub": "110169484474386276334",        // Unique Google user ID
             *   "email": "user@example.com",
             *   "email_verified": true,
             *   "name": "John Doe",
             *   "picture": "https://...",
             *   "given_name": "John",
             *   "family_name": "Doe",
             *   "iat": 1609459200,
             *   "exp": 1609462800
             * }
             */

            // Step 3: Extract user data
            $googleUserId = $idTokenPayload['sub'];
            $email = $idTokenPayload['email'];
            $name = $idTokenPayload['name'] ?? '';
            $avatar = $idTokenPayload['picture'] ?? null;
            $emailVerified = $idTokenPayload['email_verified'] ?? false;

            // Step 4: Create or update user in database
            $user = $this->findOrCreateUser(
                $googleUserId,
                $email,
                $name,
                $avatar,
                $emailVerified,
                $tokens['refresh_token'] ?? null
            );

            // Step 5: Generate application token (Laravel Sanctum)
            // This is YOUR app's token, separate from Google's tokens
            $appToken = $user->createToken('google-auth')->plainTextToken;

            Log::info('User authenticated successfully', [
                'user_id' => $user->id,
                'email' => $user->email,
            ]);

            // Step 6: Return response with application token
            return response()->json([
                'success' => true,
                'message' => 'Authentication successful',
                'data' => [
                    'token' => $appToken,
                    'token_type' => 'Bearer',
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'avatar' => $user->avatar,
                        'email_verified' => $user->email_verified_at !== null,
                    ],
                ],
            ], 200);

        } catch (Exception $e) {
            Log::error('OAuth callback failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Authentication failed',
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Find existing user or create new one
     * 
     * @param string $googleUserId Unique Google user ID (sub claim)
     * @param string $email User email
     * @param string $name User full name
     * @param string|null $avatar Profile picture URL
     * @param bool $emailVerified Email verification status
     * @param string|null $refreshToken Google refresh token
     * @return User
     */
    private function findOrCreateUser(
        string $googleUserId,
        string $email,
        string $name,
        ?string $avatar,
        bool $emailVerified,
        ?string $refreshToken
    ): User {
        // Try to find user by Google ID first (most reliable)
        $user = User::where('google_id', $googleUserId)->first();

        if ($user) {
            // Update existing user
            $user->update([
                'name' => $name,
                'avatar' => $avatar,
                'google_refresh_token' => $refreshToken ? encrypt($refreshToken) : $user->google_refresh_token,
                'last_login_at' => now(),
            ]);

            Log::info('Existing user updated', ['user_id' => $user->id]);
        } else {
            // Check if user exists with same email (account linking)
            $user = User::where('email', $email)->first();

            if ($user) {
                // Link Google account to existing user
                $user->update([
                    'google_id' => $googleUserId,
                    'name' => $name,
                    'avatar' => $avatar,
                    'google_refresh_token' => $refreshToken ? encrypt($refreshToken) : null,
                    'email_verified_at' => $emailVerified && !$user->email_verified_at ? now() : $user->email_verified_at,
                    'last_login_at' => now(),
                ]);

                Log::info('Google account linked to existing user', ['user_id' => $user->id]);
            } else {
                // Create new user
                $user = User::create([
                    'google_id' => $googleUserId,
                    'name' => $name,
                    'email' => $email,
                    'avatar' => $avatar,
                    'google_refresh_token' => $refreshToken ? encrypt($refreshToken) : null,
                    'email_verified_at' => $emailVerified ? now() : null,
                    'last_login_at' => now(),
                    'password' => bcrypt(Str::random(32)), // Random password (not used)
                ]);

                Log::info('New user created', ['user_id' => $user->id]);
            }
        }

        return $user;
    }

    /**
     * Get authenticated user profile
     * 
     * GET /api/auth/user
     * Headers: Authorization: Bearer {token}
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function user(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $user->avatar,
                'email_verified' => $user->email_verified_at !== null,
                'created_at' => $user->created_at,
                'last_login_at' => $user->last_login_at,
            ],
        ]);
    }

    /**
     * Logout user (revoke token)
     * 
     * POST /api/auth/logout
     * Headers: Authorization: Bearer {token}
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function logout(Request $request): JsonResponse
    {
        // Revoke current access token
        $request->user()->currentAccessToken()->delete();

        Log::info('User logged out', [
            'user_id' => $request->user()->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully',
        ]);
    }

    /**
     * Revoke all user tokens
     * 
     * POST /api/auth/logout-all
     * Headers: Authorization: Bearer {token}
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function logoutAll(Request $request): JsonResponse
    {
        // Revoke all user tokens
        $request->user()->tokens()->delete();

        Log::info('All user tokens revoked', [
            'user_id' => $request->user()->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Logged out from all devices',
        ]);
    }
}
