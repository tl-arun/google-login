# Visual Diagrams - Google OAuth Flow

## 1. Complete System Architecture

```
┌─────────────────────────────────────────────────────────────────────────┐
│                         GOOGLE OAUTH SYSTEM                             │
└─────────────────────────────────────────────────────────────────────────┘

┌──────────────┐         ┌──────────────┐         ┌──────────────┐
│   Browser    │         │    Google    │         │   Laravel    │
│  (Frontend)  │         │    OAuth     │         │   Backend    │
│              │         │   Server     │         │              │
└──────┬───────┘         └──────┬───────┘         └──────┬───────┘
       │                        │                        │
       │                        │                        │
       │                  ┌─────▼─────┐                 │
       │                  │  MySQL    │                 │
       │                  │ Database  │                 │
       │                  └───────────┘                 │
       │                        │                        │
       └────────────────────────┴────────────────────────┘
```

## 2. OAuth Flow Sequence

```
User          Frontend        Google          Backend         Database
 │                │              │                │               │
 │  Click Login   │              │                │               │
 ├───────────────>│              │                │               │
 │                │              │                │               │
 │                │ Redirect     │                │               │
 │                ├─────────────>│                │               │
 │                │              │                │               │
 │  Enter Creds   │              │                │               │
 ├───────────────────────────────>│                │               │
 │                │              │                │               │
 │  Grant Consent │              │                │               │
 ├───────────────────────────────>│                │               │
 │                │              │                │               │
 │                │ Redirect     │                │               │
 │                │  with code   │                │               │
 │                │<─────────────┤                │               │
 │                │              │                │               │
 │                │ Send code    │                │               │
 │                ├──────────────────────────────>│               │
 │                │              │                │               │
 │                │              │ Exchange code  │               │
 │                │              │<───────────────┤               │
 │                │              │                │               │
 │                │              │ Return tokens  │               │
 │                │              ├───────────────>│               │
 │                │              │                │               │
 │                │              │                │ Create user   │
 │                │              │                ├──────────────>│
 │                │              │                │               │
 │                │              │                │ User created  │
 │                │              │                │<──────────────┤
 │                │              │                │               │
 │                │ Return token │                │               │
 │                │<──────────────────────────────┤               │
 │                │              │                │               │
 │  Show Profile  │              │                │               │
 │<───────────────┤              │                │               │
 │                │              │                │               │
```

## 3. Token Exchange Detail

```
┌─────────────────────────────────────────────────────────────────┐
│                    TOKEN EXCHANGE PROCESS                       │
└─────────────────────────────────────────────────────────────────┘

Backend                          Google OAuth Server
   │                                     │
   │  POST /token                        │
   │  ─────────────────────────────────> │
   │                                     │
   │  Body:                              │
   │  {                                  │
   │    code: "4/0AX4XfWh...",          │
   │    client_id: "123...",            │
   │    client_secret: "GOCSPX...",     │
   │    redirect_uri: "http://...",     │
   │    grant_type: "authorization_code"│
   │  }                                  │
   │                                     │
   │                                     │  ┌──────────────┐
   │                                     │  │  Validate:   │
   │                                     │  │  - Code      │
   │                                     │  │  - Client ID │
   │                                     │  │  - Secret    │
   │                                     │  │  - Redirect  │
   │                                     │  └──────────────┘
   │                                     │
   │  200 OK                             │
   │  <───────────────────────────────── │
   │                                     │
   │  Response:                          │
   │  {                                  │
   │    access_token: "ya29...",        │
   │    id_token: "eyJhbGc...",         │
   │    refresh_token: "1//0g...",      │
   │    expires_in: 3599,               │
   │    token_type: "Bearer"            │
   │  }                                  │
   │                                     │
```

## 4. ID Token Validation

```
┌─────────────────────────────────────────────────────────────────┐
│                   ID TOKEN VALIDATION                           │
└─────────────────────────────────────────────────────────────────┘

Backend                          Google
   │                                │
   │  1. Receive ID Token           │
   │  eyJhbGciOiJSUzI1NiIs...       │
   │                                │
   │  2. Fetch Public Keys          │
   │  ──────────────────────────────>│
   │                                │
   │  3. Return JWKS                │
   │  <──────────────────────────────│
   │  {                             │
   │    keys: [{                    │
   │      kid: "...",               │
   │      n: "...",                 │
   │      e: "AQAB"                 │
   │    }]                          │
   │  }                             │
   │                                │
   │  4. Decode Token               │
   │  ┌──────────────────┐          │
   │  │ Header:          │          │
   │  │ {                │          │
   │  │   alg: "RS256",  │          │
   │  │   kid: "..."     │          │
   │  │ }                │          │
   │  └──────────────────┘          │
   │                                │
   │  5. Find Matching Key          │
   │  (using kid)                   │
   │                                │
   │  6. Verify Signature           │
   │  ┌──────────────────┐          │
   │  │ RS256 Algorithm  │          │
   │  │ Public Key       │          │
   │  │ Signature        │          │
   │  └──────────────────┘          │
   │                                │
   │  7. Validate Claims            │
   │  ┌──────────────────┐          │
   │  │ iss = Google?    │          │
   │  │ aud = client_id? │          │
   │  │ exp > now?       │          │
   │  └──────────────────┘          │
   │                                │
   │  8. Extract User Info          │
   │  {                             │
   │    sub: "110169...",           │
   │    email: "user@...",          │
   │    name: "John Doe"            │
   │  }                             │
   │                                │
```

## 5. Token Lifecycle

```
┌─────────────────────────────────────────────────────────────────┐
│                      TOKEN LIFECYCLE                            │
└─────────────────────────────────────────────────────────────────┘

Time: 0 min                    60 min                   Indefinite
  │                              │                           │
  │                              │                           │
  ▼                              ▼                           ▼
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│ Authorization   │    │  Access Token   │    │ Refresh Token   │
│     Code        │    │                 │    │                 │
│                 │    │  Valid: 1 hour  │    │  Valid: Years   │
│ Valid: 10 min   │    │                 │    │                 │
│ One-time use    │    │  Multiple use   │    │  Multiple use   │
└─────────────────┘    └─────────────────┘    └─────────────────┘
        │                       │                       │
        │                       │                       │
        ▼                       ▼                       ▼
   Exchange for            Access APIs            Get new tokens
     tokens                                              │
                                                         │
                                                         ▼
                                              ┌─────────────────┐
                                              │  New Access     │
                                              │    Token        │
                                              │                 │
                                              │  Valid: 1 hour  │
                                              └─────────────────┘
```

## 6. Database Schema Relationships

```
┌─────────────────────────────────────────────────────────────────┐
│                    DATABASE SCHEMA                              │
└─────────────────────────────────────────────────────────────────┘

┌──────────────────────────┐
│         users            │
├──────────────────────────┤
│ id (PK)                  │
│ name                     │
│ email (UNIQUE)           │
│ password                 │
│ google_id (UNIQUE)       │◄─────┐
│ avatar                   │      │
│ google_refresh_token     │      │
│ email_verified_at        │      │
│ last_login_at            │      │
│ created_at               │      │
│ updated_at               │      │
└──────────────────────────┘      │
            │                     │
            │ 1:N                 │
            │                     │
            ▼                     │
┌──────────────────────────┐      │
│ personal_access_tokens   │      │
├──────────────────────────┤      │
│ id (PK)                  │      │
│ tokenable_type           │──────┘
│ tokenable_id (FK)        │
│ name                     │
│ token (UNIQUE)           │
│ abilities                │
│ last_used_at             │
│ expires_at               │
│ created_at               │
│ updated_at               │
└──────────────────────────┘
```

## 7. Security Layers

```
┌─────────────────────────────────────────────────────────────────┐
│                     SECURITY LAYERS                             │
└─────────────────────────────────────────────────────────────────┘

Layer 1: Transport Security
┌─────────────────────────────────────────────────────────────────┐
│                          HTTPS/TLS                              │
│  • Encrypts all data in transit                                 │
│  • Prevents man-in-the-middle attacks                           │
└─────────────────────────────────────────────────────────────────┘

Layer 2: OAuth Security
┌─────────────────────────────────────────────────────────────────┐
│  • State parameter (CSRF protection)                            │
│  • Authorization code (one-time use)                            │
│  • Client secret (never exposed)                                │
│  • Redirect URI validation                                      │
└─────────────────────────────────────────────────────────────────┘

Layer 3: Token Security
┌─────────────────────────────────────────────────────────────────┐
│  • JWT signature verification                                   │
│  • Token expiration                                             │
│  • Issuer validation                                            │
│  • Audience validation                                          │
└─────────────────────────────────────────────────────────────────┘

Layer 4: Application Security
┌─────────────────────────────────────────────────────────────────┐
│  • Sanctum token hashing                                        │
│  • Refresh token encryption                                     │
│  • Rate limiting                                                │
│  • Input validation                                             │
└─────────────────────────────────────────────────────────────────┘

Layer 5: Database Security
┌─────────────────────────────────────────────────────────────────┐
│  • Encrypted sensitive data                                     │
│  • Hashed tokens                                                │
│  • Prepared statements (SQL injection prevention)               │
└─────────────────────────────────────────────────────────────────┘
```

## 8. API Request Flow

```
┌─────────────────────────────────────────────────────────────────┐
│                   PROTECTED API REQUEST                         │
└─────────────────────────────────────────────────────────────────┘

Frontend                 Backend                  Database
   │                        │                         │
   │  GET /api/profile      │                         │
   │  Authorization: Bearer │                         │
   │  ─────────────────────>│                         │
   │                        │                         │
   │                        │  1. Extract token       │
   │                        │     from header         │
   │                        │                         │
   │                        │  2. Hash token          │
   │                        │     SHA-256             │
   │                        │                         │
   │                        │  3. Query database      │
   │                        │  ──────────────────────>│
   │                        │                         │
   │                        │  SELECT * FROM          │
   │                        │  personal_access_tokens │
   │                        │  WHERE token = hash     │
   │                        │                         │
   │                        │  4. Return token + user │
   │                        │  <──────────────────────┤
   │                        │                         │
   │                        │  5. Check expiration    │
   │                        │     (if set)            │
   │                        │                         │
   │                        │  6. Attach user to      │
   │                        │     request             │
   │                        │                         │
   │                        │  7. Execute controller  │
   │                        │     $request->user()    │
   │                        │                         │
   │  200 OK                │                         │
   │  <─────────────────────┤                         │
   │                        │                         │
   │  {                     │                         │
   │    user: {...}         │                         │
   │  }                     │                         │
   │                        │                         │
```

## 9. Error Flow

```
┌─────────────────────────────────────────────────────────────────┐
│                      ERROR SCENARIOS                            │
└─────────────────────────────────────────────────────────────────┘

Scenario 1: Invalid Authorization Code
Frontend ──[code]──> Backend ──[code]──> Google
                                            │
                                            ▼
                                      ┌──────────┐
                                      │  Error:  │
                                      │ invalid_ │
                                      │  grant   │
                                      └──────────┘
                                            │
                                            ▼
                     Backend <──[400]──────┤
                        │
                        ▼
                  ┌──────────┐
                  │   Log    │
                  │  error   │
                  └──────────┘
                        │
                        ▼
Frontend <──[400]──────┤
    │
    ▼
┌──────────┐
│  Show    │
│  error   │
│ message  │
└──────────┘

Scenario 2: Expired Token
Frontend ──[expired token]──> Backend
                                 │
                                 ▼
                           ┌──────────┐
                           │ Sanctum  │
                           │ validate │
                           └──────────┘
                                 │
                                 ▼
                           ┌──────────┐
                           │  Token   │
                           │   not    │
                           │  found   │
                           └──────────┘
                                 │
                                 ▼
Frontend <──[401]──────────────┤
    │
    ▼
┌──────────┐
│ Redirect │
│    to    │
│  login   │
└──────────┘
```

## 10. Token Storage Strategy

```
┌─────────────────────────────────────────────────────────────────┐
│                   TOKEN STORAGE STRATEGY                        │
└─────────────────────────────────────────────────────────────────┘

┌──────────────────────────────────────────────────────────────┐
│                        FRONTEND                              │
├──────────────────────────────────────────────────────────────┤
│                                                              │
│  localStorage                                                │
│  ┌────────────────────────────────────────────────────┐     │
│  │  app_token: "1|abcdefgh..."                        │     │
│  │  user_data: {"id": 1, "name": "John", ...}        │     │
│  └────────────────────────────────────────────────────┘     │
│                                                              │
│  ⚠️  Vulnerable to XSS                                       │
│  ✅  Persists across sessions                                │
│  ✅  Easy to implement                                       │
│                                                              │
└──────────────────────────────────────────────────────────────┘

┌──────────────────────────────────────────────────────────────┐
│                        BACKEND                               │
├──────────────────────────────────────────────────────────────┤
│                                                              │
│  Database (personal_access_tokens)                           │
│  ┌────────────────────────────────────────────────────┐     │
│  │  token: "hashed_token_here" (SHA-256)              │     │
│  │  tokenable_id: 1                                   │     │
│  │  abilities: ["*"]                                  │     │
│  │  expires_at: null                                  │     │
│  └────────────────────────────────────────────────────┘     │
│                                                              │
│  Database (users)                                            │
│  ┌────────────────────────────────────────────────────┐     │
│  │  google_refresh_token: "encrypted_token"           │     │
│  │  (Laravel encryption)                              │     │
│  └────────────────────────────────────────────────────┘     │
│                                                              │
│  ✅  Secure (hashed/encrypted)                               │
│  ✅  Can revoke anytime                                      │
│  ✅  Audit trail                                             │
│                                                              │
└──────────────────────────────────────────────────────────────┘
```

## 11. Multi-User Scenario

```
┌─────────────────────────────────────────────────────────────────┐
│                   MULTIPLE USERS FLOW                           │
└─────────────────────────────────────────────────────────────────┘

User A                  User B                  Database
  │                       │                         │
  │  Login with Google    │                         │
  ├──────────────────────>│                         │
  │                       │                         │
  │  Token A              │                         │
  │<──────────────────────┤                         │
  │                       │                         │
  │                       │  Login with Google      │
  │                       ├────────────────────────>│
  │                       │                         │
  │                       │  Token B                │
  │                       │<────────────────────────┤
  │                       │                         │
  │  API Request          │                         │
  │  (Token A)            │                         │
  ├──────────────────────────────────────────────────>
  │                       │                         │
  │  User A Data          │                         │
  │<──────────────────────────────────────────────────
  │                       │                         │
  │                       │  API Request            │
  │                       │  (Token B)              │
  │                       ├────────────────────────>│
  │                       │                         │
  │                       │  User B Data            │
  │                       │<────────────────────────┤
  │                       │                         │

Database State:
┌──────────────────────────────────────────────────────────┐
│ users                                                    │
├──────────────────────────────────────────────────────────┤
│ id: 1, email: userA@example.com, google_id: 123...      │
│ id: 2, email: userB@example.com, google_id: 456...      │
└──────────────────────────────────────────────────────────┘

┌──────────────────────────────────────────────────────────┐
│ personal_access_tokens                                   │
├──────────────────────────────────────────────────────────┤
│ id: 1, tokenable_id: 1, token: hash(Token A)            │
│ id: 2, tokenable_id: 2, token: hash(Token B)            │
└──────────────────────────────────────────────────────────┘
```

## 12. Refresh Token Flow

```
┌─────────────────────────────────────────────────────────────────┐
│                   REFRESH TOKEN FLOW                            │
└─────────────────────────────────────────────────────────────────┘

Time: 0 min                    60 min                   61 min
  │                              │                         │
  │  Initial Auth                │  Access Token Expires   │
  │                              │                         │
  ▼                              ▼                         ▼
┌─────────────┐            ┌─────────────┐         ┌─────────────┐
│ Get Tokens  │            │   Try API   │         │   Refresh   │
│             │            │    Call     │         │    Token    │
│ access_token│            │             │         │             │
│ refresh_token            │   401 Error │         │  Request    │
└─────────────┘            └─────────────┘         └─────────────┘
      │                          │                         │
      │                          │                         ▼
      │                          │                  ┌─────────────┐
      │                          │                  │   Google    │
      │                          │                  │  validates  │
      │                          │                  │   refresh   │
      │                          │                  │    token    │
      │                          │                  └─────────────┘
      │                          │                         │
      │                          │                         ▼
      │                          │                  ┌─────────────┐
      │                          │                  │  New access │
      │                          │                  │    token    │
      │                          │                  └─────────────┘
      │                          │                         │
      │                          │                         ▼
      │                          │                  ┌─────────────┐
      │                          │                  │  Retry API  │
      │                          │                  │    call     │
      │                          │                  │             │
      │                          │                  │   Success   │
      │                          │                  └─────────────┘
      │                          │                         
      ▼                          ▼                         
  Store in DB              Return error              Return data
```

## Summary

These diagrams illustrate:

1. **System Architecture** - Overall component structure
2. **OAuth Flow** - Complete authentication sequence
3. **Token Exchange** - Detailed token request/response
4. **ID Token Validation** - JWT verification process
5. **Token Lifecycle** - Token expiration and refresh
6. **Database Schema** - Data relationships
7. **Security Layers** - Multiple security mechanisms
8. **API Requests** - Protected endpoint flow
9. **Error Handling** - Common error scenarios
10. **Token Storage** - Frontend and backend storage
11. **Multi-User** - Concurrent user handling
12. **Refresh Flow** - Token refresh mechanism

Use these diagrams to:
- Understand the complete flow
- Explain to team members
- Prepare for interviews
- Debug issues
- Design similar systems

