# Testing & Debugging Guide

## Manual Testing Checklist

### 1. Backend Health Check

```bash
# Test backend is running
curl http://localhost:8000/api/health

# Expected response:
{
  "status": "ok",
  "timestamp": "2024-01-01T12:00:00.000000Z"
}
```

### 2. OAuth Redirect URL Generation

```bash
# Test redirect URL generation
curl http://localhost:8000/api/auth/google/redirect

# Expected response:
{
  "url": "https://accounts.google.com/o/oauth2/v2/auth?client_id=...",
  "state": "random-state-string"
}
```

### 3. Complete OAuth Flow

**Step 1: Open Frontend**
```
http://localhost:3000
```

**Step 2: Click "Sign in with Google"**
- Should redirect to Google
- URL should contain your client_id
- URL should contain state parameter

**Step 3: Select Google Account**
- Should show consent screen
- Should list requested permissions

**Step 4: Grant Permissions**
- Should redirect back to your app
- URL should contain code parameter
- Should show loading screen

**Step 5: Verify Authentication**
- Should show user profile
- Should display name, email, avatar
- Token should be stored in localStorage

### 4. Protected API Endpoints

**Get User Profile:**
```bash
TOKEN="your-token-here"

curl -H "Authorization: Bearer $TOKEN" \
     http://localhost:8000/api/auth/user

# Expected response:
{
  "success": true,
  "data": {
    "id": 1,
    "name": "John Doe",
    "email": "user@example.com",
    "avatar": "https://...",
    "email_verified": true,
    "created_at": "2024-01-01T12:00:00.000000Z",
    "last_login_at": "2024-01-01T12:00:00.000000Z"
  }
}
```

**Get Profile:**
```bash
curl -H "Authorization: Bearer $TOKEN" \
     http://localhost:8000/api/profile
```

**Get Orders:**
```bash
curl -H "Authorization: Bearer $TOKEN" \
     http://localhost:8000/api/orders
```

### 5. Logout

```bash
curl -X POST \
     -H "Authorization: Bearer $TOKEN" \
     http://localhost:8000/api/auth/logout

# Expected response:
{
  "success": true,
  "message": "Logged out successfully"
}
```

## Error Testing

### 1. Invalid Authorization Code

```bash
curl -X POST \
     -H "Content-Type: application/json" \
     -d '{"code":"invalid_code"}' \
     http://localhost:8000/api/auth/google/callback

# Expected response:
{
  "success": false,
  "message": "Authentication failed",
  "error": "Failed to exchange code for tokens"
}
```

### 2. Missing Authorization Code

```bash
curl -X POST \
     -H "Content-Type: application/json" \
     -d '{}' \
     http://localhost:8000/api/auth/google/callback

# Expected response:
{
  "message": "The code field is required.",
  "errors": {
    "code": ["The code field is required."]
  }
}
```

### 3. Invalid Token

```bash
curl -H "Authorization: Bearer invalid_token" \
     http://localhost:8000/api/profile

# Expected response:
{
  "message": "Unauthenticated."
}
```

### 4. Missing Token

```bash
curl http://localhost:8000/api/profile

# Expected response:
{
  "message": "Unauthenticated."
}
```

### 5. Expired Token

```bash
# Use an expired token
curl -H "Authorization: Bearer expired_token" \
     http://localhost:8000/api/profile

# Expected response:
{
  "message": "Unauthenticated."
}
```

## Debugging Tools

### 1. Laravel Logs

```bash
# Watch logs in real-time
tail -f backend/storage/logs/laravel.log

# View last 50 lines
tail -n 50 backend/storage/logs/laravel.log

# Search for errors
grep "ERROR" backend/storage/logs/laravel.log

# Search for OAuth events
grep "OAuth" backend/storage/logs/laravel.log
```

### 2. Database Inspection

```bash
# Connect to database
mysql -u root -p google_oauth_db

# Or use Laravel Tinker
php artisan tinker
```

**Check users:**
```php
>>> User::all();
>>> User::where('email', 'user@example.com')->first();
>>> User::find(1);
```

**Check tokens:**
```php
>>> DB::table('personal_access_tokens')->get();
>>> DB::table('personal_access_tokens')->where('tokenable_id', 1)->get();
```

**Count records:**
```php
>>> User::count();
>>> DB::table('personal_access_tokens')->count();
```

### 3. Browser Developer Tools

**Console Tab:**
- Check for JavaScript errors
- View console.log() output
- Monitor network requests

**Network Tab:**
- View all HTTP requests
- Check request/response headers
- Inspect request/response bodies
- Check status codes

**Application Tab:**
- View localStorage
- Check stored tokens
- Inspect cookies

### 4. Postman/Insomnia Testing

**Create Collection:**

1. **Get OAuth URL**
   - Method: GET
   - URL: `http://localhost:8000/api/auth/google/redirect`

2. **Handle Callback** (manual testing only)
   - Method: POST
   - URL: `http://localhost:8000/api/auth/google/callback`
   - Body: `{"code": "authorization_code_here"}`

3. **Get User**
   - Method: GET
   - URL: `http://localhost:8000/api/auth/user`
   - Headers: `Authorization: Bearer {{token}}`

4. **Get Profile**
   - Method: GET
   - URL: `http://localhost:8000/api/profile`
   - Headers: `Authorization: Bearer {{token}}`

5. **Logout**
   - Method: POST
   - URL: `http://localhost:8000/api/auth/logout`
   - Headers: `Authorization: Bearer {{token}}`

## Common Issues & Solutions

### Issue 1: "redirect_uri_mismatch"

**Symptoms:**
```
Error 400: redirect_uri_mismatch
```

**Debug Steps:**
1. Check Google Console redirect URI
2. Check `.env` GOOGLE_REDIRECT_URI
3. Check `app.js` CONFIG.GOOGLE_REDIRECT_URI
4. Verify exact match (no trailing slash)

**Solution:**
```bash
# Google Console
http://localhost:3000/auth/callback

# .env
GOOGLE_REDIRECT_URI=http://localhost:3000/auth/callback

# app.js
GOOGLE_REDIRECT_URI: 'http://localhost:3000/auth/callback'
```

### Issue 2: CORS Error

**Symptoms:**
```
Access to fetch at 'http://localhost:8000/api/auth/google/callback' 
from origin 'http://localhost:3000' has been blocked by CORS policy
```

**Debug Steps:**
1. Check `config/cors.php`
2. Check `.env` FRONTEND_URL
3. Clear Laravel config cache
4. Restart Laravel server

**Solution:**
```php
// config/cors.php
'allowed_origins' => [
    'http://localhost:3000',
    env('FRONTEND_URL'),
],
'supports_credentials' => true,
```

```bash
php artisan config:clear
php artisan serve
```

### Issue 3: Token Not Stored

**Symptoms:**
- User authenticated but token not in localStorage
- Page refresh loses authentication

**Debug Steps:**
1. Open browser console
2. Check for JavaScript errors
3. Check Network tab for API response
4. Check Application tab for localStorage

**Solution:**
```javascript
// Check if token is returned
console.log('Token:', data.data.token);

// Check if localStorage is working
localStorage.setItem('test', 'value');
console.log(localStorage.getItem('test'));
```

### Issue 4: "Invalid ID Token"

**Symptoms:**
```
Invalid ID token: Failed to decode
```

**Debug Steps:**
1. Check `firebase/php-jwt` is installed
2. Verify system time is correct
3. Check Google's public keys are accessible
4. Check token format

**Solution:**
```bash
# Install JWT library
composer require firebase/php-jwt

# Check system time
date

# Test Google's public keys
curl https://www.googleapis.com/oauth2/v3/certs
```

### Issue 5: Database Connection Error

**Symptoms:**
```
SQLSTATE[HY000] [1045] Access denied for user
```

**Debug Steps:**
1. Check `.env` database credentials
2. Verify database exists
3. Test database connection
4. Check MySQL is running

**Solution:**
```bash
# Test database connection
mysql -u root -p

# Create database if needed
CREATE DATABASE google_oauth_db;

# Update .env
DB_DATABASE=google_oauth_db
DB_USERNAME=root
DB_PASSWORD=your_password

# Clear config cache
php artisan config:clear
```

## Performance Testing

### 1. Response Time Testing

```bash
# Test backend response time
time curl http://localhost:8000/api/health

# Test with authentication
time curl -H "Authorization: Bearer $TOKEN" \
     http://localhost:8000/api/profile
```

### 2. Load Testing with Apache Bench

```bash
# Install Apache Bench
sudo apt-get install apache2-utils  # Ubuntu
brew install httpd  # macOS

# Test health endpoint
ab -n 100 -c 10 http://localhost:8000/api/health

# Test protected endpoint
ab -n 100 -c 10 -H "Authorization: Bearer $TOKEN" \
   http://localhost:8000/api/profile
```

### 3. Database Query Performance

```php
// Enable query logging
DB::enableQueryLog();

// Perform operations
$user = User::with('tokens')->find(1);

// View queries
dd(DB::getQueryLog());
```

## Security Testing

### 1. Test CSRF Protection

```javascript
// Try without state parameter
const authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' +
  'client_id=...' +
  '&redirect_uri=...' +
  '&response_type=code' +
  '&scope=openid email profile';
  // Missing state parameter

// Should fail validation in callback
```

### 2. Test Token Validation

```bash
# Try with modified token
curl -H "Authorization: Bearer modified_token" \
     http://localhost:8000/api/profile

# Should return 401 Unauthenticated
```

### 3. Test SQL Injection

```bash
# Try SQL injection in code parameter
curl -X POST \
     -H "Content-Type: application/json" \
     -d '{"code":"1; DROP TABLE users;--"}' \
     http://localhost:8000/api/auth/google/callback

# Should be safely handled by Laravel
```

### 4. Test XSS

```javascript
// Try XSS in user data
const maliciousName = '<script>alert("XSS")</script>';

// Should be escaped when displayed
document.getElementById('userName').textContent = maliciousName;
```

## Automated Testing

### 1. PHPUnit Tests

```php
// tests/Feature/GoogleAuthTest.php
namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_endpoint()
    {
        $response = $this->get('/api/health');
        
        $response->assertStatus(200)
                 ->assertJson(['status' => 'ok']);
    }

    public function test_redirect_endpoint()
    {
        $response = $this->get('/api/auth/google/redirect');
        
        $response->assertStatus(200)
                 ->assertJsonStructure(['url', 'state']);
    }

    public function test_callback_requires_code()
    {
        $response = $this->postJson('/api/auth/google/callback', []);
        
        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['code']);
    }

    public function test_protected_route_requires_auth()
    {
        $response = $this->get('/api/profile');
        
        $response->assertStatus(401);
    }

    public function test_protected_route_with_auth()
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;
        
        $response = $this->withHeader('Authorization', "Bearer $token")
                         ->get('/api/profile');
        
        $response->assertStatus(200);
    }
}
```

**Run tests:**
```bash
php artisan test
php artisan test --filter GoogleAuthTest
```

### 2. JavaScript Tests (Jest)

```javascript
// frontend/tests/auth.test.js
describe('OAuth Flow', () => {
  test('generates random state', () => {
    const state1 = generateRandomState();
    const state2 = generateRandomState();
    
    expect(state1).not.toBe(state2);
    expect(state1.length).toBeGreaterThan(0);
  });

  test('constructs OAuth URL correctly', () => {
    const url = constructOAuthUrl();
    
    expect(url).toContain('accounts.google.com');
    expect(url).toContain('client_id=');
    expect(url).toContain('redirect_uri=');
    expect(url).toContain('state=');
  });

  test('validates state parameter', () => {
    sessionStorage.setItem('oauth_state', 'abc123');
    
    expect(validateState('abc123')).toBe(true);
    expect(validateState('xyz789')).toBe(false);
  });
});
```

## Monitoring & Logging

### 1. Custom Logging

```php
// Add to GoogleAuthController
use Illuminate\Support\Facades\Log;

Log::channel('oauth')->info('OAuth flow started', [
    'ip' => $request->ip(),
    'user_agent' => $request->userAgent(),
]);

Log::channel('oauth')->info('Token exchange successful', [
    'user_id' => $user->id,
    'email' => $user->email,
]);

Log::channel('oauth')->error('OAuth failed', [
    'error' => $e->getMessage(),
    'code' => $code,
]);
```

### 2. Create OAuth Log Channel

```php
// config/logging.php
'channels' => [
    'oauth' => [
        'driver' => 'daily',
        'path' => storage_path('logs/oauth.log'),
        'level' => 'info',
        'days' => 14,
    ],
],
```

### 3. Monitor Logs

```bash
# Watch OAuth logs
tail -f storage/logs/oauth.log

# Count successful authentications
grep "Token exchange successful" storage/logs/oauth.log | wc -l

# Count failed attempts
grep "OAuth failed" storage/logs/oauth.log | wc -l
```

## Debugging Checklist

When something goes wrong, check in this order:

1. **Browser Console**
   - [ ] No JavaScript errors
   - [ ] Network requests successful
   - [ ] Token stored in localStorage

2. **Network Tab**
   - [ ] All requests return 200 (or expected status)
   - [ ] Request headers correct
   - [ ] Response bodies contain expected data

3. **Backend Logs**
   - [ ] No PHP errors
   - [ ] OAuth flow logged correctly
   - [ ] Database queries successful

4. **Database**
   - [ ] User created/updated
   - [ ] Token stored
   - [ ] Relationships correct

5. **Configuration**
   - [ ] `.env` variables correct
   - [ ] Google Console settings match
   - [ ] CORS configured
   - [ ] Routes registered

6. **Google Console**
   - [ ] OAuth client enabled
   - [ ] Redirect URIs correct
   - [ ] Scopes configured
   - [ ] Test users added (if external)

## Best Practices

1. **Always test locally first**
2. **Use version control** (git)
3. **Keep logs clean** (rotate old logs)
4. **Test error scenarios** (not just happy path)
5. **Monitor production** (set up alerts)
6. **Document issues** (and solutions)
7. **Test on multiple browsers**
8. **Test with different Google accounts**
9. **Test token expiration**
10. **Test logout flow**

## Useful Commands

```bash
# Clear all Laravel caches
php artisan optimize:clear

# View routes
php artisan route:list

# View logs
tail -f storage/logs/laravel.log

# Database console
php artisan tinker

# Run migrations
php artisan migrate

# Rollback migrations
php artisan migrate:rollback

# Fresh migration
php artisan migrate:fresh

# Seed database
php artisan db:seed

# Run tests
php artisan test

# Clear config cache
php artisan config:clear

# Clear route cache
php artisan route:clear

# Clear view cache
php artisan view:clear
```

