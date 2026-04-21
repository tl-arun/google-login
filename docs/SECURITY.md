# Security Best Practices for Google OAuth

## Critical Security Rules

### 1. NEVER Expose Client Secret

**❌ WRONG:**
```javascript
// Frontend code - NEVER DO THIS!
const clientSecret = 'GOCSPX-abc123def456';
```

**✅ CORRECT:**
```php
// Backend only
$clientSecret = config('services.google.client_secret');
```

**Why:**
- Anyone can view frontend source code
- Leaked secret allows impersonation of your app
- Attackers can obtain tokens for any user
- Must rotate secret if exposed (breaks all existing flows)

### 2. Always Use HTTPS in Production

**❌ WRONG:**
```
http://myapp.com/auth/callback
```

**✅ CORRECT:**
```
https://myapp.com/auth/callback
```

**Why:**
- OAuth 2.0 spec requires HTTPS
- Prevents token interception
- Protects authorization codes
- Google may reject HTTP redirect URIs

**Development Exception:**
- localhost can use HTTP
- Use HTTPS even in staging

### 3. Validate State Parameter (CSRF Protection)

**❌ WRONG:**
```javascript
// No state validation
const code = urlParams.get('code');
sendToBackend(code);
```

**✅ CORRECT:**
```javascript
const state = urlParams.get('state');
const storedState = sessionStorage.getItem('oauth_state');

if (state !== storedState) {
    throw new Error('Invalid state - possible CSRF attack');
}

sessionStorage.removeItem('oauth_state');
```

**Attack Without State:**
1. Attacker starts OAuth flow
2. Captures authorization code
3. Tricks victim into visiting callback URL with attacker's code
4. Victim's session linked to attacker's account

### 4. Validate ID Token Properly

**Required Validations:**

```php
// 1. Verify signature
$decoded = JWT::decode($idToken, $publicKeys);

// 2. Validate issuer
if (!in_array($payload['iss'], ['https://accounts.google.com', 'accounts.google.com'])) {
    throw new Exception('Invalid issuer');
}

// 3. Validate audience
if ($payload['aud'] !== $clientId) {
    throw new Exception('Invalid audience');
}

// 4. Check expiration (done automatically by JWT library)
if ($payload['exp'] < time()) {
    throw new Exception('Token expired');
}

// 5. Validate issued at time
if ($payload['iat'] > time()) {
    throw new Exception('Token issued in future');
}
```

**Why Each Validation Matters:**
- **Signature**: Proves token from Google, not forged
- **Issuer**: Prevents tokens from other providers
- **Audience**: Prevents tokens meant for other apps
- **Expiration**: Prevents replay attacks
- **Issued At**: Prevents future-dated tokens

### 5. Secure Token Storage

**Frontend:**

**❌ WRONG:**
```javascript
// Vulnerable to XSS
localStorage.setItem('token', token);
```

**✅ CORRECT:**
```javascript
// Option 1: HttpOnly Cookie (best)
// Set by backend, not accessible to JavaScript
Set-Cookie: token=abc123; HttpOnly; Secure; SameSite=Strict

// Option 2: Memory only (lost on refresh)
let token = null; // In closure or React state
```

**Backend:**

**❌ WRONG:**
```php
// Plain text storage
$user->google_refresh_token = $refreshToken;
```

**✅ CORRECT:**
```php
// Encrypted storage
$user->google_refresh_token = encrypt($refreshToken);

// Later retrieval
$refreshToken = decrypt($user->google_refresh_token);
```

### 6. Validate Redirect URI Strictly

**❌ WRONG:**
```php
// Partial match
if (str_contains($redirectUri, 'myapp.com')) {
    // Allow
}
```

**✅ CORRECT:**
```php
// Exact match
$allowedUris = [
    'https://myapp.com/auth/callback',
    'https://staging.myapp.com/auth/callback',
];

if (!in_array($redirectUri, $allowedUris, true)) {
    throw new Exception('Invalid redirect URI');
}
```

**Why:**
- Prevents open redirect vulnerabilities
- Prevents authorization code theft
- Google also validates, but defense in depth

### 7. Implement Rate Limiting

**Laravel Implementation:**
```php
// routes/api.php
Route::middleware('throttle:5,1')->group(function () {
    Route::post('/auth/google/callback', [GoogleAuthController::class, 'handleCallback']);
});
```

**Custom Rate Limiting:**
```php
use Illuminate\Support\Facades\RateLimiter;

RateLimiter::for('oauth', function (Request $request) {
    return Limit::perMinute(5)->by($request->ip());
});
```

**Why:**
- Prevents brute force attacks
- Prevents code enumeration
- Protects against DoS
- Limits damage from leaked codes

### 8. Secure Error Handling

**❌ WRONG:**
```php
catch (Exception $e) {
    return response()->json([
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
        'client_secret' => config('services.google.client_secret'),
    ]);
}
```

**✅ CORRECT:**
```php
catch (Exception $e) {
    // Log detailed error server-side
    Log::error('OAuth error', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString(),
        'ip' => $request->ip(),
    ]);
    
    // Return generic error to client
    return response()->json([
        'success' => false,
        'message' => 'Authentication failed',
    ], 400);
}
```

**Why:**
- Prevents information leakage
- Hides internal implementation details
- Protects against reconnaissance
- Maintains user experience

### 9. Protect Against XSS

**Vulnerabilities:**
```javascript
// ❌ Dangerous
document.getElementById('name').innerHTML = userData.name;
```

**Protection:**
```javascript
// ✅ Safe
document.getElementById('name').textContent = userData.name;

// ✅ Or sanitize
import DOMPurify from 'dompurify';
element.innerHTML = DOMPurify.sanitize(userData.name);
```

**Why:**
- Prevents script injection
- Protects stored tokens
- Prevents session hijacking

### 10. Implement CORS Properly

**❌ WRONG:**
```php
// Allow all origins
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Credentials: true');
```

**✅ CORRECT:**
```php
// config/cors.php
'allowed_origins' => [
    'http://localhost:3000',
    'https://myapp.com',
],
'supports_credentials' => true,
```

**Why:**
- Prevents unauthorized domains from accessing API
- Protects against CSRF when using cookies
- Limits attack surface

## Common Vulnerabilities

### 1. Authorization Code Interception

**Attack:**
- Attacker intercepts code in transit
- Uses code before legitimate client

**Mitigation:**
- Use HTTPS
- Implement PKCE
- Short code expiration
- One-time use enforcement

### 2. Token Theft

**Attack:**
- XSS attack steals token from localStorage
- Attacker uses token to access API

**Mitigation:**
- Use HttpOnly cookies
- Implement CSP headers
- Sanitize all user input
- Short token expiration

### 3. CSRF Attack

**Attack:**
- Attacker tricks user into OAuth flow
- Links victim's session to attacker's account

**Mitigation:**
- Validate state parameter
- Use SameSite cookies
- Implement CSRF tokens

### 4. Open Redirect

**Attack:**
- Attacker modifies redirect_uri
- Steals authorization code

**Mitigation:**
- Exact redirect URI matching
- Whitelist allowed URIs
- Google validates, but defense in depth

### 5. Replay Attacks

**Attack:**
- Attacker captures and reuses tokens

**Mitigation:**
- Short token expiration
- Token rotation
- Nonce in ID tokens
- Log and detect duplicate usage

## Security Checklist

### Before Production:

- [ ] All traffic uses HTTPS
- [ ] Client secret in environment variables (not code)
- [ ] State parameter validated
- [ ] ID token signature verified
- [ ] Redirect URIs whitelisted
- [ ] Rate limiting implemented
- [ ] Tokens stored securely (encrypted refresh tokens)
- [ ] Error messages don't leak sensitive info
- [ ] Logging implemented for security events
- [ ] CORS configured properly
- [ ] XSS protection in place
- [ ] CSRF protection enabled
- [ ] Token expiration handled
- [ ] Refresh token rotation implemented
- [ ] Security headers configured (CSP, HSTS, etc.)

### Monitoring:

- [ ] Alert on multiple failed auth attempts
- [ ] Monitor token exchange failures
- [ ] Track unusual access patterns
- [ ] Log all authentication events
- [ ] Monitor for token reuse attempts

### Incident Response:

- [ ] Procedure to rotate client secret
- [ ] Ability to revoke all user tokens
- [ ] Ability to revoke specific tokens
- [ ] Logging for forensics
- [ ] User notification system

## Security Headers

```php
// app/Http/Middleware/SecurityHeaders.php
public function handle($request, Closure $next)
{
    $response = $next($request);
    
    $response->headers->set('X-Content-Type-Options', 'nosniff');
    $response->headers->set('X-Frame-Options', 'DENY');
    $response->headers->set('X-XSS-Protection', '1; mode=block');
    $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    $response->headers->set('Content-Security-Policy', "default-src 'self'");
    
    return $response;
}
```

## Encryption Best Practices

**Refresh Token Encryption:**
```php
// Storing
$user->google_refresh_token = encrypt($refreshToken);

// Retrieving
$refreshToken = decrypt($user->google_refresh_token);
```

**Laravel uses:**
- AES-256-CBC encryption
- Key from APP_KEY in .env
- Authenticated encryption (prevents tampering)

**Key Management:**
- Generate strong APP_KEY: `php artisan key:generate`
- Never commit APP_KEY to version control
- Rotate keys periodically
- Use key management service in production

## Compliance Considerations

### GDPR:
- Allow users to delete their data
- Provide data export functionality
- Log consent
- Allow token revocation

### Data Minimization:
- Only request necessary scopes
- Don't store unnecessary user data
- Delete old tokens
- Implement data retention policies

### Audit Trail:
- Log all authentication events
- Track token issuance
- Monitor access patterns
- Retain logs per compliance requirements

