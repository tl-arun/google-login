# Understanding OAuth Tokens - Complete Guide

## The Three Token Types

In a Google OAuth flow with Laravel backend, you deal with THREE different types of tokens. Understanding the difference is crucial for interviews and implementation.

```
┌─────────────────────────────────────────────────────────────┐
│                    GOOGLE TOKENS                            │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  1. Authorization Code                                      │
│     - One-time use                                          │
│     - Expires in 10 minutes                                 │
│     - Exchanged for tokens                                  │
│                                                             │
│  2. Access Token                                            │
│     - Access Google APIs                                    │
│     - Expires in 1 hour                                     │
│     - Opaque string                                         │
│                                                             │
│  3. ID Token (JWT)                                          │
│     - User identity proof                                   │
│     - Expires in 1 hour                                     │
│     - Contains user info                                    │
│                                                             │
│  4. Refresh Token                                           │
│     - Get new access tokens                                 │
│     - Long-lived (months/years)                             │
│     - Optional                                              │
│                                                             │
└─────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────┐
│                    YOUR APP TOKEN                           │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  Laravel Sanctum Token                                      │
│     - Authenticates user in YOUR app                        │
│     - Expires based on your config                          │
│     - Stored in your database                               │
│     - Used for all API requests                             │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

## 1. Authorization Code

### What is it?

A temporary, one-time use code that proves the user granted permission to your app.

### Example

```
4/0AX4XfWh1234567890abcdefghijklmnopqrstuvwxyz
```

### Properties

- **Lifetime**: ~10 minutes
- **Usage**: One-time only
- **Purpose**: Exchange for tokens
- **Bound to**: client_id, redirect_uri, scope
- **Format**: Opaque string

### How You Get It

```
User completes OAuth flow → Google redirects to:
http://localhost:3000/auth/callback?code=4/0AX4XfWh...&state=abc123
```

### How You Use It

```php
// Send to Google's token endpoint
POST https://oauth2.googleapis.com/token
{
  "code": "4/0AX4XfWh...",
  "client_id": "...",
  "client_secret": "...",
  "redirect_uri": "...",
  "grant_type": "authorization_code"
}
```

### Security Notes

- Cannot be used to access APIs
- Expires quickly
- One-time use prevents replay attacks
- Must be exchanged server-side (requires client_secret)

### Interview Question

**Q: Why not send tokens directly instead of authorization code?**

**A:** Security. The authorization code flow ensures:
1. Client secret never exposed to browser
2. Tokens obtained server-side only
3. Code is bound to specific client and redirect URI
4. One-time use prevents interception attacks

## 2. Access Token

### What is it?

A token that grants access to Google's APIs on behalf of the user.

### Example

```
ya29.a0AfH6SMBx1234567890abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ
```

### Properties

- **Lifetime**: 1 hour (3599 seconds)
- **Usage**: Multiple times until expiration
- **Purpose**: Access Google APIs (Gmail, Calendar, Drive, etc.)
- **Format**: Opaque string (not JWT)
- **Scope**: Limited to requested permissions

### How You Get It

```json
// Response from token exchange
{
  "access_token": "ya29.a0AfH6SMBx...",
  "expires_in": 3599,
  "token_type": "Bearer",
  "scope": "openid email profile"
}
```

### How You Use It

```http
GET /oauth2/v2/userinfo HTTP/1.1
Host: www.googleapis.com
Authorization: Bearer ya29.a0AfH6SMBx...
```

```php
// Laravel
$response = Http::withToken($accessToken)
    ->get('https://www.googleapis.com/oauth2/v2/userinfo');
```

### What You Can Do With It

```php
// Get user info
GET https://www.googleapis.com/oauth2/v2/userinfo

// Get Gmail messages (if scope granted)
GET https://gmail.googleapis.com/gmail/v1/users/me/messages

// Get Calendar events (if scope granted)
GET https://www.googleapis.com/calendar/v3/calendars/primary/events
```

### Security Notes

- Treat as sensitive (like a password)
- Don't store in frontend (use backend only)
- Short-lived (1 hour)
- Scope-limited (can only access granted permissions)

### Interview Question

**Q: Can you decode an access token to see user info?**

**A:** No. Google's access tokens are opaque strings, not JWTs. They're validated by Google's servers. To get user info, you must call the UserInfo endpoint with the access token.

## 3. ID Token (JWT)

### What is it?

A JSON Web Token (JWT) that contains user identity information, signed by Google.

### Example

```
eyJhbGciOiJSUzI1NiIsImtpZCI6IjI3ZTNiMGY2YzlhMWQyZTRmNWI2YzdkOGU5ZjBhMWIyYzNkNGU1ZjYiLCJ0eXAiOiJKV1QifQ.eyJpc3MiOiJodHRwczovL2FjY291bnRzLmdvb2dsZS5jb20iLCJhenAiOiIxMjM0NTY3ODkuYXBwcy5nb29nbGV1c2VyY29udGVudC5jb20iLCJhdWQiOiIxMjM0NTY3ODkuYXBwcy5nb29nbGV1c2VyY29udGVudC5jb20iLCJzdWIiOiIxMTAxNjk0ODQ0NzQzODYyNzYzMzQiLCJlbWFpbCI6InVzZXJAZXhhbXBsZS5jb20iLCJlbWFpbF92ZXJpZmllZCI6dHJ1ZSwiYXRfaGFzaCI6IkhLNkVfUDZEaDhZOTNtUk50c0RCMVEiLCJuYW1lIjoiSm9obiBEb2UiLCJwaWN0dXJlIjoiaHR0cHM6Ly9saDMuZ29vZ2xldXNlcmNvbnRlbnQuY29tL2EtL0FPaDE0R2kuLi4iLCJnaXZlbl9uYW1lIjoiSm9obiIsImZhbWlseV9uYW1lIjoiRG9lIiwibG9jYWxlIjoiZW4iLCJpYXQiOjE2MDk0NTkyMDAsImV4cCI6MTYwOTQ2MjgwMH0.SflKxwRJSMeKKF2QT4fwpMeJf36POk6yJV_adQssw5c
```

### Structure

```
Header.Payload.Signature
```

**Decoded Header:**
```json
{
  "alg": "RS256",
  "kid": "27e3b0f6c9a1d2e4f5b6c7d8e9f0a1b2c3d4e5f6",
  "typ": "JWT"
}
```

**Decoded Payload:**
```json
{
  "iss": "https://accounts.google.com",
  "azp": "123456789.apps.googleusercontent.com",
  "aud": "123456789.apps.googleusercontent.com",
  "sub": "110169484474386276334",
  "email": "user@example.com",
  "email_verified": true,
  "at_hash": "HK6E_P6Dh8Y93mRNtsDB1Q",
  "name": "John Doe",
  "picture": "https://lh3.googleusercontent.com/a-/AOh14Gi...",
  "given_name": "John",
  "family_name": "Doe",
  "locale": "en",
  "iat": 1609459200,
  "exp": 1609462800
}
```

### Properties

- **Lifetime**: 1 hour
- **Usage**: Verify user identity
- **Purpose**: Authentication (not authorization)
- **Format**: JWT (can decode and verify)
- **Contains**: User information

### How You Get It

```json
// Response from token exchange
{
  "id_token": "eyJhbGciOiJSUzI1NiIs...",
  "access_token": "ya29.a0AfH6SMBx...",
  ...
}
```

### How You Use It

```php
// Decode and verify
use Firebase\JWT\JWT;
use Firebase\JWT\JWK;

$jwks = Http::get('https://www.googleapis.com/oauth2/v3/certs')->json();
$publicKeys = JWK::parseKeySet($jwks);

$decoded = JWT::decode($idToken, $publicKeys);

// Extract user info
$userId = $decoded->sub;
$email = $decoded->email;
$name = $decoded->name;
```

### Claims Explained

| Claim | Description | Example |
|-------|-------------|---------|
| `iss` | Issuer (who created token) | `https://accounts.google.com` |
| `sub` | Subject (unique user ID) | `110169484474386276334` |
| `aud` | Audience (who token is for) | Your client_id |
| `exp` | Expiration time | `1609462800` (Unix timestamp) |
| `iat` | Issued at time | `1609459200` (Unix timestamp) |
| `email` | User's email | `user@example.com` |
| `email_verified` | Email verification status | `true` |
| `name` | Full name | `John Doe` |
| `picture` | Avatar URL | `https://...` |
| `given_name` | First name | `John` |
| `family_name` | Last name | `Doe` |
| `locale` | User's locale | `en` |
| `azp` | Authorized party | Your client_id |
| `at_hash` | Access token hash | For validation |

### Security Notes

- Signature must be verified
- Issuer must be Google
- Audience must match your client_id
- Expiration must be checked
- Cannot be used to access APIs

### Interview Question

**Q: Why do we need both access_token and id_token?**

**A:** They serve different purposes:
- **access_token**: Authorization - "What can I access?" (Google APIs)
- **id_token**: Authentication - "Who am I?" (User identity)

You use id_token to verify user identity, then issue your own app token for authorization in your app.

## 4. Refresh Token

### What is it?

A long-lived token used to obtain new access tokens without user interaction.

### Example

```
1//0gHXKp1234567890abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ
```

### Properties

- **Lifetime**: Long-lived (months to years)
- **Usage**: Multiple times
- **Purpose**: Get new access tokens
- **Format**: Opaque string
- **Revocable**: User can revoke anytime

### How You Get It

```json
// Response from token exchange (only with access_type=offline)
{
  "access_token": "ya29.a0AfH6SMBx...",
  "id_token": "eyJhbGciOiJSUzI1NiIs...",
  "refresh_token": "1//0gHXKp...",
  "expires_in": 3599
}
```

**Important:** Only provided when:
- `access_type=offline` in authorization request
- `prompt=consent` (forces consent screen)
- First time user grants permission (or after revocation)

### How You Use It

```php
// When access token expires
$response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
    'client_id' => $clientId,
    'client_secret' => $clientSecret,
    'refresh_token' => $refreshToken,
    'grant_type' => 'refresh_token',
]);

// Response
{
  "access_token": "ya29.new-token...",
  "expires_in": 3599,
  "token_type": "Bearer",
  "scope": "openid email profile"
}
```

### Storage

```php
// Store encrypted in database
$user->google_refresh_token = encrypt($refreshToken);
$user->save();

// Retrieve and decrypt
$refreshToken = decrypt($user->google_refresh_token);
```

### Security Notes

- Treat as highly sensitive (like passwords)
- Store encrypted
- Never expose to frontend
- Can be revoked by user
- Revoke on suspicious activity

## 5. Application Token (Laravel Sanctum)

### What is it?

YOUR application's authentication token, separate from Google's tokens.

### Example

```
1|abcdefghijklmnopqrstuvwxyz1234567890ABCDEFGHIJKLMNOPQRSTUVWXYZ
```

### Properties

- **Lifetime**: Configurable (default: no expiration)
- **Usage**: Multiple times
- **Purpose**: Authenticate requests to YOUR API
- **Format**: `{token_id}|{plain_text_token}`
- **Storage**: Hashed in your database

### How You Generate It

```php
// After successful OAuth
$token = $user->createToken('google-auth')->plainTextToken;

// Return to frontend
return response()->json([
    'token' => $token,
    'token_type' => 'Bearer',
]);
```

### How Frontend Uses It

```javascript
// Store in localStorage
localStorage.setItem('app_token', token);

// Use in API requests
fetch('http://localhost:8000/api/profile', {
    headers: {
        'Authorization': `Bearer ${token}`,
    }
});
```

### How Backend Validates It

```php
// Sanctum middleware automatically:
// 1. Extracts token from Authorization header
// 2. Hashes the token
// 3. Queries database for matching hash
// 4. Loads associated user
// 5. Attaches user to request

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/profile', function (Request $request) {
        $user = $request->user(); // Authenticated user
        return response()->json($user);
    });
});
```

### Database Storage

```sql
-- Sanctum stores hashed token
INSERT INTO personal_access_tokens (
    tokenable_type,
    tokenable_id,
    name,
    token,  -- SHA-256 hash of plain text token
    abilities,
    created_at
) VALUES (
    'App\\Models\\User',
    1,
    'google-auth',
    'hashed_token_here',
    '["*"]',
    NOW()
);
```

### Security Notes

- Plain text token only shown once (at creation)
- Stored as hash in database
- Cannot be retrieved (only validated)
- Can set expiration
- Can revoke anytime

## Token Lifecycle Comparison

```
┌─────────────────────┬──────────────┬─────────────┬──────────────┐
│ Token Type          │ Lifetime     │ Usage       │ Purpose      │
├─────────────────────┼──────────────┼─────────────┼──────────────┤
│ Authorization Code  │ 10 minutes   │ One-time    │ Get tokens   │
│ Access Token        │ 1 hour       │ Multiple    │ Google APIs  │
│ ID Token            │ 1 hour       │ One-time*   │ Identity     │
│ Refresh Token       │ Long-lived   │ Multiple    │ Refresh      │
│ App Token (Sanctum) │ Configurable │ Multiple    │ Your API     │
└─────────────────────┴──────────────┴─────────────┴──────────────┘

* ID token used once for identity verification, then discarded
```

## Complete Flow with All Tokens

```
Step 1: User Authenticates
  ↓
Step 2: Google Returns Authorization Code
  code: "4/0AX4XfWh..."
  ↓
Step 3: Backend Exchanges Code for Tokens
  Request: code + client_secret
  ↓
Step 4: Google Returns Tokens
  {
    access_token: "ya29.a0AfH6SMBx...",
    id_token: "eyJhbGciOiJSUzI1NiIs...",
    refresh_token: "1//0gHXKp..."
  }
  ↓
Step 5: Backend Validates ID Token
  - Verify signature
  - Extract user info (sub, email, name)
  ↓
Step 6: Backend Creates/Updates User
  - Store user in database
  - Store refresh_token (encrypted)
  ↓
Step 7: Backend Issues App Token
  app_token: "1|abcdefghijklmnop..."
  ↓
Step 8: Frontend Stores App Token
  localStorage.setItem('app_token', token)
  ↓
Step 9: Frontend Makes API Requests
  Authorization: Bearer {app_token}
  ↓
Step 10: Backend Validates App Token
  - Sanctum middleware
  - Load user from database
  ↓
Step 11: Return Protected Data
```

## When to Use Each Token

### Authorization Code
- **When**: Immediately after OAuth callback
- **Where**: Backend only
- **Action**: Exchange for tokens
- **Then**: Discard (one-time use)

### Access Token
- **When**: Need to access Google APIs
- **Where**: Backend only
- **Action**: Call Google APIs
- **Storage**: Don't store (short-lived)
- **Refresh**: Use refresh token when expired

### ID Token
- **When**: Need to verify user identity
- **Where**: Backend only
- **Action**: Decode, validate, extract user info
- **Storage**: Don't store (use once)
- **Validation**: Verify signature, issuer, audience, expiration

### Refresh Token
- **When**: Access token expired
- **Where**: Backend only (database)
- **Action**: Get new access token
- **Storage**: Encrypted in database
- **Security**: Treat as password

### App Token (Sanctum)
- **When**: All API requests to your app
- **Where**: Frontend (localStorage) + Backend (database)
- **Action**: Authenticate user
- **Storage**: Plain text in frontend, hashed in backend
- **Validation**: Sanctum middleware

## Token Security Comparison

```
┌─────────────────────┬──────────────┬──────────────┬──────────────┐
│ Token Type          │ Exposure     │ Storage      │ Sensitivity  │
├─────────────────────┼──────────────┼──────────────┼──────────────┤
│ Authorization Code  │ Frontend     │ Temporary    │ Medium       │
│ Access Token        │ Backend only │ Don't store  │ High         │
│ ID Token            │ Backend only │ Don't store  │ Medium       │
│ Refresh Token       │ Backend only │ DB encrypted │ Very High    │
│ App Token (Sanctum) │ Both         │ Frontend +DB │ High         │
└─────────────────────┴──────────────┴──────────────┴──────────────┘
```

## Common Mistakes

### ❌ Mistake 1: Storing Google Tokens in Frontend

```javascript
// WRONG
localStorage.setItem('google_access_token', accessToken);
```

**Why wrong:** Exposes Google tokens to XSS attacks

**Correct:** Only store your app token in frontend

### ❌ Mistake 2: Using Access Token for Authentication

```php
// WRONG
$user = $this->getUserByAccessToken($accessToken);
```

**Why wrong:** Access tokens are for authorization, not authentication

**Correct:** Use ID token for authentication

### ❌ Mistake 3: Not Validating ID Token

```php
// WRONG
$payload = json_decode(base64_decode(explode('.', $idToken)[1]));
$email = $payload->email;
```

**Why wrong:** No signature verification, can be forged

**Correct:** Use JWT library to verify signature

### ❌ Mistake 4: Storing Refresh Token Unencrypted

```php
// WRONG
$user->google_refresh_token = $refreshToken;
```

**Why wrong:** Refresh tokens are long-lived and highly sensitive

**Correct:** Always encrypt

```php
$user->google_refresh_token = encrypt($refreshToken);
```

### ❌ Mistake 5: Confusing Token Purposes

```javascript
// WRONG - Using Google access token for your API
fetch('/api/profile', {
    headers: {
        'Authorization': `Bearer ${googleAccessToken}`
    }
});
```

**Why wrong:** Your API expects YOUR app token, not Google's

**Correct:** Use Sanctum token

## Interview Questions

### Q1: What happens if access token is stolen?

**A:** 
- Attacker can access Google APIs on user's behalf
- Limited to granted scopes
- Expires in 1 hour
- Cannot get new tokens (needs refresh token)
- Mitigation: Short expiration, HTTPS, don't store in frontend

### Q2: What happens if refresh token is stolen?

**A:**
- Attacker can get new access tokens indefinitely
- Can access Google APIs long-term
- Very serious security breach
- Mitigation: Encrypt in database, detect unusual usage, allow user to revoke

### Q3: Why issue your own app token instead of using Google's?

**A:**
1. **Separation of concerns**: Your app's auth is independent of Google
2. **Flexibility**: Control expiration, revocation, abilities
3. **Multiple providers**: Can support Google, Facebook, GitHub with same app token
4. **Security**: Google tokens never exposed to frontend
5. **Simplicity**: Frontend only deals with one token

### Q4: Can you use ID token to access Google APIs?

**A:** No. ID token is for authentication only. It proves user identity but doesn't grant API access. Use access token for API calls.

### Q5: How do you verify ID token signature?

**A:**
1. Fetch Google's public keys (JWKS endpoint)
2. Extract `kid` from ID token header
3. Find matching public key
4. Verify signature using RS256 algorithm
5. If signature valid, token is authentic

## Practical Examples

### Example 1: Complete Token Flow

```php
// 1. Exchange code for tokens
$tokens = Http::asForm()->post('https://oauth2.googleapis.com/token', [
    'code' => $authorizationCode,
    'client_id' => $clientId,
    'client_secret' => $clientSecret,
    'grant_type' => 'authorization_code',
])->json();

// 2. Validate ID token
$idToken = $tokens['id_token'];
$payload = JWT::decode($idToken, $publicKeys);

// 3. Create user
$user = User::updateOrCreate(
    ['google_id' => $payload->sub],
    ['email' => $payload->email, 'name' => $payload->name]
);

// 4. Store refresh token
if (isset($tokens['refresh_token'])) {
    $user->google_refresh_token = encrypt($tokens['refresh_token']);
    $user->save();
}

// 5. Issue app token
$appToken = $user->createToken('google-auth')->plainTextToken;

// 6. Return to frontend
return ['token' => $appToken];
```

### Example 2: Using Refresh Token

```php
// When access token expires
public function refreshGoogleToken(User $user)
{
    $refreshToken = decrypt($user->google_refresh_token);
    
    $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
        'client_id' => config('services.google.client_id'),
        'client_secret' => config('services.google.client_secret'),
        'refresh_token' => $refreshToken,
        'grant_type' => 'refresh_token',
    ]);
    
    if ($response->failed()) {
        // Refresh token invalid or revoked
        // User needs to re-authenticate
        throw new Exception('Refresh token invalid');
    }
    
    $tokens = $response->json();
    
    // New access token (no new refresh token)
    return $tokens['access_token'];
}
```

### Example 3: Accessing Google API

```php
// Get user's Gmail messages
public function getGmailMessages(User $user)
{
    // Get fresh access token
    $accessToken = $this->getValidAccessToken($user);
    
    // Call Gmail API
    $response = Http::withToken($accessToken)
        ->get('https://gmail.googleapis.com/gmail/v1/users/me/messages');
    
    return $response->json();
}

private function getValidAccessToken(User $user)
{
    // Check if we have a valid access token
    // If expired, use refresh token to get new one
    if ($this->isAccessTokenExpired($user)) {
        return $this->refreshGoogleToken($user);
    }
    
    return $user->google_access_token;
}
```

## Summary

**Remember:**
1. **Authorization Code** → Get tokens (one-time)
2. **Access Token** → Access Google APIs (1 hour)
3. **ID Token** → Verify identity (one-time validation)
4. **Refresh Token** → Get new access tokens (long-lived)
5. **App Token** → Authenticate in YOUR app (your control)

**Key Insight:**
Google tokens are for interacting with Google. Your app token is for interacting with your app. Keep them separate and use each for its intended purpose.

