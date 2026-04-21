<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Firebase\JWT\JWT;
use Firebase\JWT\JWK;
use Exception;

/**
 * Google OAuth Service
 * 
 * Handles all Google OAuth 2.0 operations including:
 * - Token exchange
 * - ID token validation
 * - User info retrieval
 */
class GoogleOAuthService
{
    private string $clientId;
    private string $clientSecret;
    private string $redirectUri;
    private string $tokenUri;
    private string $userinfoUri;
    private string $jwksUri;

    public function __construct()
    {
        $this->clientId = config('services.google.client_id');
        $this->clientSecret = config('services.google.client_secret');
        $this->redirectUri = config('services.google.redirect_uri');
        $this->tokenUri = config('services.google.token_uri');
        $this->userinfoUri = config('services.google.userinfo_uri');
        $this->jwksUri = config('services.google.jwks_uri');
    }

    /**
     * Exchange authorization code for tokens
     * 
     * @param string $code Authorization code from Google
     * @return array Token response containing access_token, id_token, etc.
     * @throws Exception
     */
    public function exchangeCodeForTokens(string $code): array
    {
        Log::info('Exchanging authorization code for tokens', [
            'code_length' => strlen($code)
        ]);

        // Make POST request to Google's token endpoint
        $response = Http::asForm()->post($this->tokenUri, [
            'code' => $code,
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'redirect_uri' => $this->redirectUri,
            'grant_type' => 'authorization_code',
        ]);

        // Log the request details (without sensitive data)
        Log::info('Token exchange request sent', [
            'endpoint' => $this->tokenUri,
            'status' => $response->status(),
        ]);

        if ($response->failed()) {
            $error = $response->json();
            Log::error('Token exchange failed', [
                'status' => $response->status(),
                'error' => $error,
            ]);

            throw new Exception(
                $error['error_description'] ?? 'Failed to exchange code for tokens',
                $response->status()
            );
        }

        $tokens = $response->json();

        Log::info('Token exchange successful', [
            'has_access_token' => isset($tokens['access_token']),
            'has_id_token' => isset($tokens['id_token']),
            'has_refresh_token' => isset($tokens['refresh_token']),
            'expires_in' => $tokens['expires_in'] ?? null,
        ]);

        return $tokens;
    }

    /**
     * Validate and decode ID token (JWT)
     * 
     * Performs the following validations:
     * 1. Signature verification using Google's public keys
     * 2. Issuer validation (must be from Google)
     * 3. Audience validation (must match our client_id)
     * 4. Expiration check
     * 
     * @param string $idToken JWT token from Google
     * @return array Decoded token payload
     * @throws Exception
     */
    public function validateIdToken(string $idToken): array
    {
        Log::info('Validating ID token');

        try {
            // Fetch Google's public keys for signature verification
            $jwks = $this->fetchGooglePublicKeys();

            // Decode and verify the JWT
            // This automatically validates:
            // - Signature using RS256 algorithm
            // - Expiration time (exp claim)
            $decoded = JWT::decode($idToken, $jwks);
            $payload = (array) $decoded;

            Log::info('ID token decoded successfully', [
                'sub' => $payload['sub'] ?? null,
                'email' => $payload['email'] ?? null,
            ]);

            // Validate issuer
            if (!in_array($payload['iss'] ?? '', ['https://accounts.google.com', 'accounts.google.com'])) {
                throw new Exception('Invalid token issuer');
            }

            // Validate audience (must match our client_id)
            if (($payload['aud'] ?? '') !== $this->clientId) {
                throw new Exception('Invalid token audience');
            }

            // Check if email is verified
            if (!($payload['email_verified'] ?? false)) {
                Log::warning('Email not verified by Google', [
                    'email' => $payload['email'] ?? null
                ]);
            }

            return $payload;

        } catch (Exception $e) {
            Log::error('ID token validation failed', [
                'error' => $e->getMessage(),
            ]);
            throw new Exception('Invalid ID token: ' . $e->getMessage());
        }
    }

    /**
     * Fetch user information from Google using access token
     * 
     * @param string $accessToken Google access token
     * @return array User information
     * @throws Exception
     */
    public function fetchUserInfo(string $accessToken): array
    {
        Log::info('Fetching user info from Google');

        $response = Http::withToken($accessToken)
            ->get($this->userinfoUri);

        if ($response->failed()) {
            Log::error('Failed to fetch user info', [
                'status' => $response->status(),
            ]);
            throw new Exception('Failed to fetch user information');
        }

        $userInfo = $response->json();

        Log::info('User info fetched successfully', [
            'id' => $userInfo['id'] ?? null,
            'email' => $userInfo['email'] ?? null,
        ]);

        return $userInfo;
    }

    /**
     * Fetch Google's public keys for JWT verification
     * 
     * @return array JWK Set
     */
    private function fetchGooglePublicKeys(): array
    {
        $response = Http::get($this->jwksUri);

        if ($response->failed()) {
            throw new Exception('Failed to fetch Google public keys');
        }

        $jwks = $response->json();
        
        // Convert JWKS to format expected by Firebase JWT library
        return JWK::parseKeySet($jwks);
    }

    /**
     * Refresh access token using refresh token
     * 
     * @param string $refreshToken Refresh token from Google
     * @return array New token response
     * @throws Exception
     */
    public function refreshAccessToken(string $refreshToken): array
    {
        Log::info('Refreshing access token');

        $response = Http::asForm()->post($this->tokenUri, [
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'refresh_token' => $refreshToken,
            'grant_type' => 'refresh_token',
        ]);

        if ($response->failed()) {
            $error = $response->json();
            Log::error('Token refresh failed', [
                'error' => $error,
            ]);
            throw new Exception('Failed to refresh access token');
        }

        return $response->json();
    }

    /**
     * Revoke Google token (logout from Google)
     * 
     * @param string $token Access token or refresh token
     * @return bool Success status
     */
    public function revokeToken(string $token): bool
    {
        Log::info('Revoking Google token');

        $response = Http::asForm()->post('https://oauth2.googleapis.com/revoke', [
            'token' => $token,
        ]);

        return $response->successful();
    }
}
