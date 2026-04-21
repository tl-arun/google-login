# Google OAuth Interview Guide - Senior Level

## Core Concepts

### 1. What is OAuth 2.0?

**Answer:**
OAuth 2.0 is an authorization framework that enables third-party applications to obtain limited access to user resources without exposing user credentials. It's NOT an authentication protocol (that's OpenID Connect, which builds on OAuth 2.0).

**Key Points:**
- Delegates user authentication to the service hosting the user account
- Provides authorization tokens instead of credentials
- Separates the roles of client, resource owner, authorization server, and resource server
- Supports multiple grant types (Authorization Code, Implicit, Client Credentials, Resource Owner Password)

**Real-world analogy:** 
Like giving a valet key to a parking attendant - it grants limited access (can drive the car) without full privileges (can't open trunk/glove box).

### 2. What is the Authorization Code Grant Flow?

**Answer:**
The Authorization Code Grant is the most secure OAuth 2.0 flow, designed for confidential clients (applications with a backend server that can securely store secrets).

**Flow Steps:**
1. User clicks "Login with Google"
2. App redirects user to authorization server (Google)
3. User authenticates and grants consent
4. Authorization server redirects back with authorization code
5. App's backend exchanges code for tokens using client_secret
6. Backend receives access_token and id_token
7. App uses tokens to access protected resources

**Why it's secure:**
- Client secret never exposed to browser
- Authorization code is one-time use
- Code is bound to client_id and redirect_uri
- Tokens are obtained server-side

### 3. Authorization Code vs Implicit Flow?

**Answer:**

| Aspect | Authorization Code | Implicit |
|--------|-------------------|----------|
| Client Type | Confidential (has backend) | Public (SPA, mobile) |
| Token Location | Backend only | Browser/frontend |
| Security | High | Lower |
| Refresh Token | Yes | No |
| Client Secret | Required | Not used |
| Use Case | Traditional web apps | Legacy SPAs |
| Current Status | Recommended | Deprecated |

**Note:** Implicit flow is now deprecated. Modern SPAs should use Authorization Code with PKCE (Proof Key for Code Exchange).

### 4. What's the difference between access_token and id_token?

**Answer:**

**access_token:**
- Purpose: Authorization - grants access to APIs
- Format: Opaque string (not JWT in Google's case)
- Usage: Call Google APIs (Gmail, Calendar, Drive, etc.)
- Lifetime: Short (typically 1 hour)
- Validation: Sent to resource server, validated there
- Example: `ya29.a0AfH6SMBx...`

**id_token:**
- Purpose: Authentication - proves user identity
- Format: JWT (JSON Web Token)
- Usage: Verify who the user is
- Lifetime: Short (typically 1 hour)
- Validation: Verified by client using signature
- Contains: User info (email, name, sub, etc.)
- Example: `eyJhbGciOiJSUzI1NiIs...`

**Key Insight:** 
- access_token = "What can I do?" (authorization)
- id_token = "Who am I?" (authentication)

### 5. What is OpenID Connect (OIDC)?

**Answer:**
OpenID Connect is an authentication layer built on top of OAuth 2.0. It adds:
- Standardized user identity verification
- ID token (JWT) with user information
- UserInfo endpoint for additional claims
- Standardized scopes (openid, profile, email)

**Relationship:**
```
OpenID Connect (Authentication)
        ↓
    OAuth 2.0 (Authorization)
        ↓
    HTTP/HTTPS (Transport)
```

### 6. Explain JWT structure and validation

**Answer:**

**Structure:**
```
header.payload.signature
```

**Example:**
```
eyJhbGciOiJSUzI1NiIsImtpZCI6IjI3...  ← Header (base64url)
.
eyJpc3MiOiJodHRwczovL2FjY291bnRzLm...  ← Payload (base64url)
.
SflKxwRJSMeKKF2QT4fwpMeJf36POk6yJV...  ← Signature (base64url)
```

**Header:**
```json
{
  "alg": "RS256",
  "kid": "key-id",
  "typ": "JWT"
}
```

**Payload (Claims):**
```json
{
  "iss": "https://accounts.google.com",
  "sub": "110169484474386276334",
  "aud": "your-client-id",
  "exp": 1609462800,
  "iat": 1609459200,
  "email": "user@example.com",
  "email_verified": true
}
```

**Validation Steps:**
1. Split token into three parts
2. Decode header to get algorithm (alg) and key ID (kid)
3. Fetch public key from JWKS endpoint using kid
4. Verify signature using public key
5. Decode payload
6. Validate claims:
   - `iss`: Must be from Google
   - `aud`: Must match your client_id
   - `exp`: Must not be expired
   - `iat`: Must be in the past

### 7. Why is backend token exchange necessary?

**Answer:**

**Security Reasons:**
1. **Client Secret Protection**: The client_secret must NEVER be exposed to the browser. If leaked, anyone can impersonate your application.

2. **Token Security**: Tokens are obtained and stored server-side, never exposed to browser JavaScript where they could be stolen via XSS attacks.

3. **Code Binding**: Authorization code is bound to client_id and redirect_uri. Backend validates this binding.

4. **Audit Trail**: Backend can log all authentication attempts and token exchanges.

**Attack Prevention:**
- Prevents malicious apps from stealing authorization codes
- Prevents code replay attacks
- Prevents token theft from browser storage
- Enables server-side validation before issuing app tokens

### 8. What is the 'state' parameter and why is it important?

**Answer:**

**Purpose:** CSRF (Cross-Site Request Forgery) protection

**How it works:**
1. App generates random string (state)
2. Stores it in session/localStorage
3. Includes it in authorization URL
4. Google returns it unchanged in callback
5. App validates it matches stored value

**Attack Scenario Without State:**
```
1. Attacker initiates OAuth flow with their account
2. Attacker captures authorization code from callback
3. Attacker tricks victim into visiting callback URL with attacker's code
4. Victim's session gets linked to attacker's Google account
5. Attacker can now access victim's app data
```

**With State:**
- Each OAuth flow has unique state
- Callback with mismatched state is rejected
- Attack fails because attacker can't guess victim's state

**Best Practices:**
- Use cryptographically random values (32+ bytes)
- Store in session (server-side) or sessionStorage (client-side)
- Expire after use
- Never reuse state values

### 9. How do refresh tokens work?

**Answer:**

**Purpose:** Obtain new access tokens without user interaction

**Flow:**
```
1. Initial auth: Get access_token + refresh_token
2. Access token expires (1 hour)
3. App uses refresh_token to get new access_token
4. No user interaction needed
5. Refresh token remains valid (until revoked)
```

**Request:**
```http
POST /token HTTP/1.1
Host: oauth2.googleapis.com
Content-Type: application/x-www-form-urlencoded

grant_type=refresh_token
&refresh_token=1//0gHXKp...
&client_id=your-client-id
&client_secret=your-client-secret
```

**Response:**
```json
{
  "access_token": "ya29.new-token...",
  "expires_in": 3599,
  "token_type": "Bearer",
  "scope": "openid email profile"
}
```

**Important Notes:**
- Refresh tokens are long-lived (can last months/years)
- Store encrypted in database
- Can be revoked by user or Google
- Only issued with `access_type=offline` and `prompt=consent`
- Treat as highly sensitive (like passwords)

### 10. Token storage strategies - where to store tokens?

**Answer:**

**Frontend Token Storage:**

| Location | Security | XSS Vulnerable | CSRF Vulnerable | Best For |
|----------|----------|----------------|-----------------|----------|
| localStorage | Low | Yes | No | Not recommended |
| sessionStorage | Low | Yes | No | Not recommended |
| Cookie (HttpOnly) | High | No | Yes (use SameSite) | Recommended |
| Memory only | Highest | No | No | SPAs (lost on refresh) |

**Backend Token Storage:**

| Token Type | Storage | Encryption |
|------------|---------|------------|
| Google access_token | Don't store (short-lived) | N/A |
| Google refresh_token | Database | Yes (encrypt) |
| App access_token | Database (Sanctum) | Hashed |

**Best Practice:**
1. Frontend: Store app token in HttpOnly, Secure, SameSite cookie
2. Backend: Store refresh tokens encrypted in database
3. Never store tokens in localStorage (XSS risk)
4. Use short-lived tokens (1 hour)
5. Implement token rotation

### 11. How to handle token expiration?

**Answer:**

**Strategies:**

**1. Proactive Refresh:**
```javascript
// Check expiration before each request
if (tokenExpiresAt < Date.now() + 5 * 60 * 1000) {
  // Refresh if expires in < 5 minutes
  await refreshToken();
}
```

**2. Reactive Refresh:**
```javascript
// Catch 401 errors and refresh
try {
  await apiCall();
} catch (error) {
  if (error.status === 401) {
    await refreshToken();
    return apiCall(); // Retry
  }
}
```

**3. Silent Refresh:**
```javascript
// Refresh in background before expiration
setInterval(async () => {
  if (shouldRefresh()) {
    await refreshToken();
  }
}, 5 * 60 * 1000); // Every 5 minutes
```

**Backend Implementation:**
```php
public function refreshGoogleToken(User $user)
{
    $refreshToken = decrypt($user->google_refresh_token);
    
    $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
        'grant_type' => 'refresh_token',
        'refresh_token' => $refreshToken,
        'client_id' => config('services.google.client_id'),
        'client_secret' => config('services.google.client_secret'),
    ]);
    
    return $response->json();
}
```

### 12. Security best practices for OAuth implementation?

**Answer:**

**1. HTTPS Everywhere:**
- All OAuth flows must use HTTPS
- Prevents token interception
- Required by OAuth 2.0 spec

**2. Validate Everything:**
- State parameter (CSRF protection)
- Redirect URI (exact match)
- ID token signature
- Token expiration
- Issuer (iss claim)
- Audience (aud claim)

**3. Secret Management:**
- Never expose client_secret in frontend
- Use environment variables
- Rotate secrets periodically
- Use secret management services (AWS Secrets Manager, etc.)

**4. Token Security:**
- Store refresh tokens encrypted
- Use HttpOnly cookies for app tokens
- Implement token rotation
- Set short expiration times
- Revoke tokens on logout

**5. Input Validation:**
- Validate authorization code format
- Sanitize user input
- Validate redirect URIs against whitelist

**6. Rate Limiting:**
- Limit token exchange attempts
- Prevent brute force attacks
- Implement exponential backoff

**7. Logging & Monitoring:**
- Log all authentication attempts
- Monitor for suspicious patterns
- Alert on multiple failed attempts
- Track token usage

**8. Error Handling:**
- Don't leak sensitive info in errors
- Use generic error messages
- Log detailed errors server-side

### 13. What happens if authorization code is stolen?

**Answer:**

**Attack Scenario:**
1. Attacker intercepts authorization code (man-in-the-middle)
2. Attacker tries to exchange code for tokens

**Protections:**

**1. Code Binding:**
- Code is bound to client_id and redirect_uri
- Attacker needs both to exchange code
- Redirect URI must exactly match registered URI

**2. One-Time Use:**
- Code can only be used once
- Second exchange attempt fails
- Google may revoke all tokens from first exchange

**3. Short Expiration:**
- Code expires in ~10 minutes
- Limits attack window

**4. HTTPS:**
- Prevents interception in transit
- Required for OAuth 2.0

**5. PKCE (for public clients):**
- Adds code_challenge and code_verifier
- Prevents code interception attacks
- Recommended for SPAs and mobile apps

**Detection:**
```php
// Backend logs multiple exchange attempts
if ($codeAlreadyUsed) {
    Log::alert('Possible code theft detected', [
        'code' => $code,
        'ip' => $request->ip(),
    ]);
    // Revoke all tokens issued with this code
    revokeTokens($code);
}
```

### 14. Explain PKCE (Proof Key for Code Exchange)

**Answer:**

**Purpose:** Secure OAuth for public clients (SPAs, mobile apps) that can't store client_secret

**How it works:**

**1. Client generates:**
```javascript
// Random string (43-128 characters)
const codeVerifier = generateRandomString(128);

// SHA256 hash of verifier, base64url encoded
const codeChallenge = base64url(sha256(codeVerifier));
```

**2. Authorization request:**
```
/authorize?
  client_id=...
  &redirect_uri=...
  &code_challenge=E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM
  &code_challenge_method=S256
```

**3. Token exchange:**
```
POST /token
  code=...
  &client_id=...
  &code_verifier=dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk
```

**4. Server validates:**
```
SHA256(code_verifier) == code_challenge
```

**Security:**
- Even if code is stolen, attacker can't exchange it without code_verifier
- code_verifier never sent in authorization request
- Prevents authorization code interception attacks

### 15. How to implement logout properly?

**Answer:**

**Three Levels of Logout:**

**1. Application Logout:**
```php
// Revoke current token
$request->user()->currentAccessToken()->delete();
```

**2. Revoke All Sessions:**
```php
// Revoke all user tokens
$request->user()->tokens()->delete();
```

**3. Google Logout (Optional):**
```php
// Revoke Google tokens
Http::post('https://oauth2.googleapis.com/revoke', [
    'token' => $refreshToken,
]);
```

**Frontend:**
```javascript
async function logout() {
    // 1. Call backend logout
    await fetch('/api/auth/logout', {
        method: 'POST',
        headers: { 'Authorization': `Bearer ${token}` }
    });
    
    // 2. Clear local storage
    localStorage.removeItem('token');
    
    // 3. Optional: Redirect to Google logout
    // window.location.href = 'https://accounts.google.com/Logout';
}
```

**Best Practices:**
- Always revoke tokens on logout
- Clear all client-side storage
- Redirect to login page
- Consider revoking Google tokens for sensitive apps
- Log logout events

## Common Interview Questions

### Q: Why not use Implicit Flow?

**A:** Implicit Flow is deprecated because:
- Tokens exposed in URL (browser history, logs)
- No refresh tokens
- Vulnerable to token theft
- No client authentication
- Use Authorization Code with PKCE instead

### Q: Can I use OAuth for authentication?

**A:** OAuth 2.0 is for authorization, not authentication. However:
- OpenID Connect (built on OAuth 2.0) is for authentication
- Google OAuth uses OIDC (provides id_token)
- id_token proves user identity
- So yes, but technically you're using OIDC, not pure OAuth

### Q: What if user denies consent?

**A:** 
- Google redirects to callback with `error=access_denied`
- App should handle gracefully
- Show friendly message
- Offer alternative login methods
- Don't retry automatically (annoying)

### Q: How to handle multiple OAuth providers?

**A:**
- Normalize user data from different providers
- Use provider-specific user ID as key
- Link accounts by email (with caution)
- Store provider name in database
- Abstract OAuth logic into service classes

### Q: What's the difference between scope and claims?

**A:**
- **Scope**: Permissions requested (what app can access)
- **Claims**: User attributes returned (who the user is)
- Scopes determine which claims are included
- Example: `email` scope → `email` and `email_verified` claims

## Code Review Red Flags

1. ❌ Client secret in frontend code
2. ❌ Tokens in localStorage without encryption
3. ❌ No state parameter validation
4. ❌ No HTTPS in production
5. ❌ No token expiration checks
6. ❌ Storing passwords for OAuth users
7. ❌ No error handling for token exchange
8. ❌ Hardcoded redirect URIs
9. ❌ No logging for security events
10. ❌ Using deprecated Implicit Flow

## Advanced Topics

### Token Introspection
- Validate token with authorization server
- Check if token is active
- Get token metadata
- Used by resource servers

### Token Revocation
- Invalidate tokens before expiration
- Required for logout
- Prevents token reuse
- Google provides revocation endpoint

### Dynamic Client Registration
- Register OAuth clients programmatically
- No manual console configuration
- Used in multi-tenant systems

### JWT Best Practices
- Always verify signature
- Check expiration (exp)
- Validate issuer (iss)
- Validate audience (aud)
- Use standard libraries (don't roll your own)
- Be aware of algorithm confusion attacks

