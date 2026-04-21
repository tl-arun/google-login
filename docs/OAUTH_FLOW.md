# OAuth 2.0 Authorization Code Flow - Deep Dive

## What is OAuth 2.0?

OAuth 2.0 is an **authorization framework** that enables applications to obtain limited access to user accounts on an HTTP service. It works by delegating user authentication to the service that hosts the user account and authorizing third-party applications to access that user account.

### Key Concepts:

- **Resource Owner**: The user who owns the data
- **Client**: Your application (frontend + backend)
- **Authorization Server**: Google's OAuth server
- **Resource Server**: Google's API servers (user info, Gmail, etc.)
- **Authorization Grant**: Proof that user gave permission (the "code")
- **Access Token**: Key to access protected resources
- **ID Token**: JWT containing user identity information

## Authorization Code Grant Flow (Step-by-Step)

### Step 1: User Initiates Login

**Frontend Action:**
```javascript
// User clicks "Login with Google" button
const googleAuthUrl = `https://accounts.google.com/o/oauth2/v2/auth?` +
  `client_id=${CLIENT_ID}` +
  `&redirect_uri=${REDIRECT_URI}` +
  `&response_type=code` +
  `&scope=openid email profile` +
  `&state=${RANDOM_STATE}` +
  `&access_type=offline` +
  `&prompt=consent`;

window.location.href = googleAuthUrl;
```

**HTTP Request:**
```http
GET /o/oauth2/v2/auth HTTP/1.1
Host: accounts.google.com

Parameters:
  client_id=123456789.apps.googleusercontent.com
  redirect_uri=http://localhost:3000/auth/callback
  response_type=code
  scope=openid email profile
  state=random_csrf_token_xyz123
  access_type=offline
  prompt=consent
```

**Parameter Explanation:**
- `client_id`: Your app's identifier from Google Console
- `redirect_uri`: Where Google sends user after authentication (must match registered URI)
- `response_type=code`: We want authorization code (not token directly)
- `scope`: What permissions we're requesting
  - `openid`: Required for OpenID Connect
  - `email`: User's email address
  - `profile`: Basic profile info (name, picture)
- `state`: CSRF protection token (verify it matches on callback)
- `access_type=offline`: Request refresh token
- `prompt=consent`: Force consent screen (ensures refresh token)

### Step 2: User Authenticates & Grants Consent

**What Happens:**
1. Google shows login page (if not logged in)
2. User enters credentials
3. Google shows consent screen listing requested permissions
4. User clicks "Allow"

**Google's Internal Process:**
- Validates client_id
- Authenticates user
- Records user's consent
- Generates one-time authorization code
- Associates code with: client_id, redirect_uri, scope, user_id

### Step 3: Google Redirects with Authorization Code

**HTTP Response:**
```http
HTTP/1.1 302 Found
Location: http://localhost:3000/auth/callback?code=4/0AX4XfWh...&state=random_csrf_token_xyz123
```

**Frontend Receives:**
```
http://localhost:3000/auth/callback?
  code=4/0AX4XfWh1234567890abcdefghijklmnop&
  state=random_csrf_token_xyz123
```

**Authorization Code Properties:**
- One-time use only
- Expires in ~10 minutes
- Bound to client_id and redirect_uri
- Cannot be used to access APIs directly

**If User Denies:**
```
http://localhost:3000/auth/callback?
  error=access_denied&
  error_description=The+user+denied+access
```

### Step 4: Frontend Sends Code to Backend

**Frontend JavaScript:**
```javascript
// Extract code from URL
const urlParams = new URLSearchParams(window.location.search);
const code = urlParams.get('code');
const state = urlParams.get('state');

// Verify state matches (CSRF protection)
if (state !== sessionStorage.getItem('oauth_state')) {
  throw new Error('Invalid state parameter');
}

// Send to backend
const response = await fetch('http://localhost:8000/api/auth/google/callback', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({ code })
});
```

**HTTP Request to Backend:**
```http
POST /api/auth/google/callback HTTP/1.1
Host: localhost:8000
Content-Type: application/json

{
  "code": "4/0AX4XfWh1234567890abcdefghijklmnop"
}
```

### Step 5: Backend Exchanges Code for Tokens

**Laravel Backend Request to Google:**
```http
POST /token HTTP/1.1
Host: oauth2.googleapis.com
Content-Type: application/x-www-form-urlencoded

code=4/0AX4XfWh1234567890abcdefghijklmnop
&client_id=123456789.apps.googleusercontent.com
&client_secret=GOCSPX-abc123def456
&redirect_uri=http://localhost:3000/auth/callback
&grant_type=authorization_code
```

**Why Backend Does This:**
- `client_secret` must NEVER be exposed to frontend
- Backend can securely store and use the secret
- Prevents malicious apps from impersonating your app

**Google's Token Response:**
```http
HTTP/1.1 200 OK
Content-Type: application/json

{
  "access_token": "ya29.a0AfH6SMBx...",
  "expires_in": 3599,
  "token_type": "Bearer",
  "scope": "openid https://www.googleapis.com/auth/userinfo.email https://www.googleapis.com/auth/userinfo.profile",
  "id_token": "eyJhbGciOiJSUzI1NiIsImtpZCI6IjI3...",
  "refresh_token": "1//0gHXKp..."
}
```

**Token Breakdown:**

1. **access_token**: 
   - Used to call Google APIs
   - Expires in 1 hour (3599 seconds)
   - Opaque string (not JWT)
   - Example use: Fetch user's Gmail, Calendar, etc.

2. **id_token** (JWT):
   - Contains user identity information
   - Signed by Google (can verify authenticity)
   - Does NOT grant API access
   - Structure: `header.payload.signature`

3. **refresh_token**:
   - Long-lived token
   - Used to get new access_token when expired
   - Only provided with `access_type=offline`
   - Store securely in database

### Step 6: Decode and Validate ID Token

**ID Token Structure:**
```
eyJhbGciOiJSUzI1NiIsImtpZCI6IjI3...  ← Header
.
eyJpc3MiOiJodHRwczovL2FjY291bnRzLm...  ← Payload
.
SflKxwRJSMeKKF2QT4fwpMeJf36POk6yJV...  ← Signature
```

**Decoded Header:**
```json
{
  "alg": "RS256",
  "kid": "27e3b0f6c9a1d2e4f5b6c7d8e9f0a1b2c3d4e5f6",
  "typ": "JWT"
}
```
- `alg`: Algorithm used (RS256 = RSA with SHA-256)
- `kid`: Key ID (which Google public key to use for verification)
- `typ`: Token type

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

**Field Explanations:**
- `iss` (Issuer): Must be "https://accounts.google.com" or "accounts.google.com"
- `aud` (Audience): Must match your client_id
- `sub` (Subject): Unique Google user ID (use this as primary identifier)
- `email`: User's email (can change!)
- `email_verified`: Whether Google verified the email
- `iat` (Issued At): Unix timestamp
- `exp` (Expiration): Unix timestamp (typically 1 hour)
- `at_hash`: Access token hash (for validation)

**Validation Steps:**
1. Verify signature using Google's public keys
2. Check `iss` is from Google
3. Check `aud` matches your client_id
4. Check `exp` hasn't passed
5. Optionally verify `at_hash` matches access_token

### Step 7: Fetch Additional User Info (Optional)

**Request:**
```http
GET /oauth2/v2/userinfo HTTP/1.1
Host: www.googleapis.com
Authorization: Bearer ya29.a0AfH6SMBx...
```

**Response:**
```json
{
  "id": "110169484474386276334",
  "email": "user@example.com",
  "verified_email": true,
  "name": "John Doe",
  "given_name": "John",
  "family_name": "Doe",
  "picture": "https://lh3.googleusercontent.com/a-/AOh14Gi...",
  "locale": "en"
}
```

**Note:** This is usually unnecessary since id_token contains this info.

## Error Scenarios

### Invalid Authorization Code
```json
{
  "error": "invalid_grant",
  "error_description": "Bad Request"
}
```
**Causes:**
- Code already used
- Code expired (>10 minutes)
- Code doesn't match client_id/redirect_uri

### Invalid Client Credentials
```json
{
  "error": "invalid_client",
  "error_description": "The OAuth client was not found."
}
```
**Causes:**
- Wrong client_id or client_secret
- Client not enabled in Google Console

### User Denied Access
```
URL: http://localhost:3000/auth/callback?error=access_denied
```

## Security Considerations

1. **State Parameter**: Always validate to prevent CSRF
2. **HTTPS Only**: Never use OAuth over HTTP in production
3. **Client Secret**: Never expose in frontend code
4. **Token Storage**: Store refresh tokens encrypted in database
5. **Redirect URI**: Must exactly match registered URI
6. **Token Expiration**: Always check exp claim
7. **Signature Verification**: Validate JWT signature with Google's public keys
