# Complete HTTP Request/Response Flow

This document shows every HTTP request and response in the Google OAuth flow at the lowest level.

## Flow Overview

```
Frontend → Google → Frontend → Backend → Google → Backend → Frontend
```

## Step 1: User Clicks "Login with Google"

### Frontend JavaScript Execution

```javascript
// User clicks button
// JavaScript constructs Google OAuth URL
const authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' +
  'client_id=123456789.apps.googleusercontent.com' +
  '&redirect_uri=http://localhost:3000/auth/callback' +
  '&response_type=code' +
  '&scope=openid%20email%20profile' +
  '&state=abc123xyz789' +
  '&access_type=offline' +
  '&prompt=consent';

// Browser redirects
window.location.href = authUrl;
```

### HTTP Request to Google

```http
GET /o/oauth2/v2/auth?client_id=123456789.apps.googleusercontent.com&redirect_uri=http%3A%2F%2Flocalhost%3A3000%2Fauth%2Fcallback&response_type=code&scope=openid%20email%20profile&state=abc123xyz789&access_type=offline&prompt=consent HTTP/1.1
Host: accounts.google.com
User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36
Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8
Accept-Language: en-US,en;q=0.5
Accept-Encoding: gzip, deflate, br
Connection: keep-alive
Upgrade-Insecure-Requests: 1
```

### Google's Response (Login Page)

```http
HTTP/1.1 200 OK
Content-Type: text/html; charset=utf-8
Set-Cookie: GAPS=1:abc123...; Path=/; Secure; HttpOnly
Set-Cookie: GALX=xyz789...; Path=/; Secure
X-Frame-Options: DENY
X-Content-Type-Options: nosniff
Strict-Transport-Security: max-age=31536000; includeSubDomains
Content-Length: 45678

<!DOCTYPE html>
<html>
  <head><title>Sign in - Google Accounts</title></head>
  <body>
    <!-- Google login form -->
  </body>
</html>
```

## Step 2: User Enters Credentials

### HTTP Request (User Submits Form)

```http
POST /signin/v2/challenge/password HTTP/1.1
Host: accounts.google.com
Content-Type: application/x-www-form-urlencoded
Cookie: GAPS=1:abc123...; GALX=xyz789...
Origin: https://accounts.google.com
Referer: https://accounts.google.com/o/oauth2/v2/auth
User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64)
Content-Length: 234

Email=user%40example.com&Passwd=user_password&PersistentCookie=yes&GALX=xyz789...
```

### Google's Response (Success)

```http
HTTP/1.1 302 Found
Location: https://accounts.google.com/o/oauth2/v2/auth/consent?...
Set-Cookie: SID=abc...; Path=/; Secure; HttpOnly
Set-Cookie: HSID=xyz...; Path=/; Secure; HttpOnly
Set-Cookie: SSID=123...; Path=/; Secure; HttpOnly; SameSite=none
```

## Step 3: User Grants Consent

### HTTP Request (Consent Screen)

```http
GET /o/oauth2/v2/auth/consent?client_id=123456789.apps.googleusercontent.com&... HTTP/1.1
Host: accounts.google.com
Cookie: SID=abc...; HSID=xyz...; SSID=123...
User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64)
```

### Google's Response (Consent Page)

```http
HTTP/1.1 200 OK
Content-Type: text/html; charset=utf-8
X-Frame-Options: DENY

<!DOCTYPE html>
<html>
  <body>
    <h1>My OAuth App wants to access your Google Account</h1>
    <p>This will allow My OAuth App to:</p>
    <ul>
      <li>See your email address</li>
      <li>See your personal info</li>
    </ul>
    <form method="POST">
      <button name="approve">Allow</button>
      <button name="deny">Deny</button>
    </form>
  </body>
</html>
```

### HTTP Request (User Clicks "Allow")

```http
POST /o/oauth2/v2/auth/consent HTTP/1.1
Host: accounts.google.com
Content-Type: application/x-www-form-urlencoded
Cookie: SID=abc...; HSID=xyz...; SSID=123...
Content-Length: 156

approve=true&client_id=123456789.apps.googleusercontent.com&state=abc123xyz789&...
```

## Step 4: Google Redirects with Authorization Code

### Google's Response (Redirect to App)

```http
HTTP/1.1 302 Found
Location: http://localhost:3000/auth/callback?code=4%2F0AX4XfWh1234567890abcdefghijklmnopqrstuvwxyz&state=abc123xyz789
Cache-Control: no-cache, no-store, max-age=0, must-revalidate
Pragma: no-cache
Expires: Mon, 01 Jan 1990 00:00:00 GMT
```

### Browser Follows Redirect

```http
GET /auth/callback?code=4/0AX4XfWh1234567890abcdefghijklmnopqrstuvwxyz&state=abc123xyz789 HTTP/1.1
Host: localhost:3000
User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64)
Accept: text/html,application/xhtml+xml,application/xml
```

### Frontend Server Response

```http
HTTP/1.1 200 OK
Content-Type: text/html; charset=utf-8
Content-Length: 5432

<!DOCTYPE html>
<html>
  <!-- Your frontend app (index.html) -->
  <script src="app.js"></script>
</html>
```

## Step 5: Frontend Sends Code to Backend

### Frontend JavaScript Execution

```javascript
// Extract code from URL
const code = '4/0AX4XfWh1234567890abcdefghijklmnopqrstuvwxyz';

// Send to backend
fetch('http://localhost:8000/api/auth/google/callback', {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
  body: JSON.stringify({ code: code })
});
```

### HTTP Request to Backend

```http
POST /api/auth/google/callback HTTP/1.1
Host: localhost:8000
Content-Type: application/json
Accept: application/json
Origin: http://localhost:3000
Referer: http://localhost:3000/auth/callback
User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64)
Content-Length: 78

{
  "code": "4/0AX4XfWh1234567890abcdefghijklmnopqrstuvwxyz"
}
```

## Step 6: Backend Exchanges Code for Tokens

### Backend PHP Execution (Laravel)

```php
// GoogleOAuthService.php
$response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
    'code' => $code,
    'client_id' => config('services.google.client_id'),
    'client_secret' => config('services.google.client_secret'),
    'redirect_uri' => config('services.google.redirect_uri'),
    'grant_type' => 'authorization_code',
]);
```

### HTTP Request to Google (Token Exchange)

```http
POST /token HTTP/1.1
Host: oauth2.googleapis.com
Content-Type: application/x-www-form-urlencoded
User-Agent: GuzzleHttp/7
Accept: application/json
Content-Length: 345

code=4%2F0AX4XfWh1234567890abcdefghijklmnopqrstuvwxyz&client_id=123456789.apps.googleusercontent.com&client_secret=GOCSPX-abc123def456&redirect_uri=http%3A%2F%2Flocalhost%3A3000%2Fauth%2Fcallback&grant_type=authorization_code
```

### Google's Response (Tokens)

```http
HTTP/1.1 200 OK
Content-Type: application/json; charset=utf-8
Cache-Control: no-cache, no-store, max-age=0, must-revalidate
Pragma: no-cache
Expires: Mon, 01 Jan 1990 00:00:00 GMT
Content-Length: 2847

{
  "access_token": "ya29.a0AfH6SMBx1234567890abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ",
  "expires_in": 3599,
  "token_type": "Bearer",
  "scope": "openid https://www.googleapis.com/auth/userinfo.email https://www.googleapis.com/auth/userinfo.profile",
  "id_token": "eyJhbGciOiJSUzI1NiIsImtpZCI6IjI3ZTNiMGY2YzlhMWQyZTRmNWI2YzdkOGU5ZjBhMWIyYzNkNGU1ZjYiLCJ0eXAiOiJKV1QifQ.eyJpc3MiOiJodHRwczovL2FjY291bnRzLmdvb2dsZS5jb20iLCJhenAiOiIxMjM0NTY3ODkuYXBwcy5nb29nbGV1c2VyY29udGVudC5jb20iLCJhdWQiOiIxMjM0NTY3ODkuYXBwcy5nb29nbGV1c2VyY29udGVudC5jb20iLCJzdWIiOiIxMTAxNjk0ODQ0NzQzODYyNzYzMzQiLCJlbWFpbCI6InVzZXJAZXhhbXBsZS5jb20iLCJlbWFpbF92ZXJpZmllZCI6dHJ1ZSwiYXRfaGFzaCI6IkhLNkVfUDZEaDhZOTNtUk50c0RCMVEiLCJuYW1lIjoiSm9obiBEb2UiLCJwaWN0dXJlIjoiaHR0cHM6Ly9saDMuZ29vZ2xldXNlcmNvbnRlbnQuY29tL2EtL0FPaDE0R2kuLi4iLCJnaXZlbl9uYW1lIjoiSm9obiIsImZhbWlseV9uYW1lIjoiRG9lIiwibG9jYWxlIjoiZW4iLCJpYXQiOjE2MDk0NTkyMDAsImV4cCI6MTYwOTQ2MjgwMH0.SflKxwRJSMeKKF2QT4fwpMeJf36POk6yJV_adQssw5c",
  "refresh_token": "1//0gHXKp1234567890abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ"
}
```

### Decoded ID Token

**Header:**
```json
{
  "alg": "RS256",
  "kid": "27e3b0f6c9a1d2e4f5b6c7d8e9f0a1b2c3d4e5f6",
  "typ": "JWT"
}
```

**Payload:**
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

## Step 7: Backend Validates ID Token

### Backend Fetches Google's Public Keys

```http
GET /oauth2/v3/certs HTTP/1.1
Host: www.googleapis.com
User-Agent: GuzzleHttp/7
Accept: application/json
```

### Google's Response (JWKS)

```http
HTTP/1.1 200 OK
Content-Type: application/json
Cache-Control: public, max-age=24000
Age: 12345
Content-Length: 1234

{
  "keys": [
    {
      "kty": "RSA",
      "alg": "RS256",
      "use": "sig",
      "kid": "27e3b0f6c9a1d2e4f5b6c7d8e9f0a1b2c3d4e5f6",
      "n": "xGOr-H7A-PWq...",
      "e": "AQAB"
    },
    {
      "kty": "RSA",
      "alg": "RS256",
      "use": "sig",
      "kid": "another-key-id",
      "n": "yHPs-I8B-QXr...",
      "e": "AQAB"
    }
  ]
}
```

### Backend Validates Token (PHP)

```php
use Firebase\JWT\JWT;
use Firebase\JWT\JWK;

// Fetch public keys
$jwks = Http::get('https://www.googleapis.com/oauth2/v3/certs')->json();
$publicKeys = JWK::parseKeySet($jwks);

// Decode and verify
$decoded = JWT::decode($idToken, $publicKeys);

// Validate claims
if ($decoded->iss !== 'https://accounts.google.com') {
    throw new Exception('Invalid issuer');
}
if ($decoded->aud !== $clientId) {
    throw new Exception('Invalid audience');
}
// exp and iat validated automatically by JWT library
```

## Step 8: Backend Creates/Updates User

### Database Query (Insert or Update)

```sql
-- Check if user exists
SELECT * FROM users WHERE google_id = '110169484474386276334';

-- If not exists, insert
INSERT INTO users (
  google_id,
  name,
  email,
  avatar,
  email_verified_at,
  google_refresh_token,
  last_login_at,
  password,
  created_at,
  updated_at
) VALUES (
  '110169484474386276334',
  'John Doe',
  'user@example.com',
  'https://lh3.googleusercontent.com/a-/AOh14Gi...',
  '2024-01-01 12:00:00',
  'encrypted_refresh_token_here',
  '2024-01-01 12:00:00',
  '$2y$10$random_bcrypt_hash',
  '2024-01-01 12:00:00',
  '2024-01-01 12:00:00'
);

-- If exists, update
UPDATE users 
SET 
  name = 'John Doe',
  avatar = 'https://lh3.googleusercontent.com/a-/AOh14Gi...',
  last_login_at = '2024-01-01 12:00:00',
  updated_at = '2024-01-01 12:00:00'
WHERE google_id = '110169484474386276334';
```

## Step 9: Backend Issues Application Token

### Database Query (Create Sanctum Token)

```sql
-- Insert personal access token
INSERT INTO personal_access_tokens (
  tokenable_type,
  tokenable_id,
  name,
  token,
  abilities,
  created_at,
  updated_at
) VALUES (
  'App\\Models\\User',
  1,
  'google-auth',
  'hashed_token_here',
  '["*"]',
  '2024-01-01 12:00:00',
  '2024-01-01 12:00:00'
);
```

### Backend Response to Frontend

```http
HTTP/1.1 200 OK
Content-Type: application/json
Access-Control-Allow-Origin: http://localhost:3000
Access-Control-Allow-Credentials: true
Content-Length: 456

{
  "success": true,
  "message": "Authentication successful",
  "data": {
    "token": "1|abcdefghijklmnopqrstuvwxyz1234567890ABCDEFGHIJKLMNOPQRSTUVWXYZ",
    "token_type": "Bearer",
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "user@example.com",
      "avatar": "https://lh3.googleusercontent.com/a-/AOh14Gi...",
      "email_verified": true
    }
  }
}
```

## Step 10: Frontend Stores Token

### JavaScript Execution

```javascript
// Receive response
const data = await response.json();

// Store token
localStorage.setItem('app_token', data.data.token);
localStorage.setItem('user_data', JSON.stringify(data.data.user));

// Display user profile
displayUserProfile(data.data.user);
```

## Step 11: Making Authenticated API Requests

### Frontend Request to Protected Endpoint

```http
GET /api/profile HTTP/1.1
Host: localhost:8000
Authorization: Bearer 1|abcdefghijklmnopqrstuvwxyz1234567890ABCDEFGHIJKLMNOPQRSTUVWXYZ
Accept: application/json
Origin: http://localhost:3000
```

### Backend Validates Token

```php
// Laravel Sanctum middleware validates token
// 1. Extract token from Authorization header
// 2. Hash token
// 3. Query database for matching token
// 4. Check expiration
// 5. Load associated user
// 6. Attach user to request
```

### Database Query (Token Validation)

```sql
SELECT 
  users.*,
  personal_access_tokens.abilities
FROM personal_access_tokens
JOIN users ON users.id = personal_access_tokens.tokenable_id
WHERE 
  personal_access_tokens.token = 'hashed_token_here'
  AND personal_access_tokens.tokenable_type = 'App\\Models\\User'
  AND (
    personal_access_tokens.expires_at IS NULL 
    OR personal_access_tokens.expires_at > NOW()
  );
```

### Backend Response

```http
HTTP/1.1 200 OK
Content-Type: application/json
Access-Control-Allow-Origin: http://localhost:3000
Content-Length: 234

{
  "success": true,
  "data": {
    "user": {
      "id": 1,
      "name": "John Doe",
      "email": "user@example.com",
      "avatar": "https://lh3.googleusercontent.com/a-/AOh14Gi...",
      "email_verified": true,
      "created_at": "2024-01-01T12:00:00.000000Z",
      "last_login_at": "2024-01-01T12:00:00.000000Z"
    },
    "message": "This is a protected route"
  }
}
```

## Step 12: Logout

### Frontend Request

```http
POST /api/auth/logout HTTP/1.1
Host: localhost:8000
Authorization: Bearer 1|abcdefghijklmnopqrstuvwxyz1234567890ABCDEFGHIJKLMNOPQRSTUVWXYZ
Accept: application/json
Content-Type: application/json
Origin: http://localhost:3000
Content-Length: 0
```

### Backend Deletes Token

```sql
DELETE FROM personal_access_tokens
WHERE 
  token = 'hashed_token_here'
  AND tokenable_type = 'App\\Models\\User'
  AND tokenable_id = 1;
```

### Backend Response

```http
HTTP/1.1 200 OK
Content-Type: application/json
Content-Length: 67

{
  "success": true,
  "message": "Logged out successfully"
}
```

### Frontend Clears Storage

```javascript
localStorage.removeItem('app_token');
localStorage.removeItem('user_data');
```

## Error Scenarios

### Invalid Authorization Code

**Request:**
```http
POST /token HTTP/1.1
Host: oauth2.googleapis.com
Content-Type: application/x-www-form-urlencoded

code=invalid_code&client_id=...&client_secret=...&grant_type=authorization_code
```

**Response:**
```http
HTTP/1.1 400 Bad Request
Content-Type: application/json

{
  "error": "invalid_grant",
  "error_description": "Bad Request"
}
```

### Expired Token

**Request:**
```http
GET /api/profile HTTP/1.1
Host: localhost:8000
Authorization: Bearer expired_token
```

**Response:**
```http
HTTP/1.1 401 Unauthorized
Content-Type: application/json

{
  "message": "Unauthenticated."
}
```

### User Denies Consent

**Google Redirect:**
```http
HTTP/1.1 302 Found
Location: http://localhost:3000/auth/callback?error=access_denied&error_description=The+user+denied+access+to+your+application
```

## Summary

Total HTTP requests in successful flow:
1. Frontend → Google (authorization request)
2. User → Google (login form submission)
3. User → Google (consent approval)
4. Google → Frontend (redirect with code)
5. Frontend → Backend (send code)
6. Backend → Google (exchange code for tokens)
7. Backend → Google (fetch public keys for validation)
8. Backend → Frontend (return app token)
9. Frontend → Backend (authenticated API requests)

Each request includes proper headers, authentication, and follows OAuth 2.0 security best practices.

