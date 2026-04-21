# Complete Setup Guide - Google OAuth with Laravel

## Prerequisites

- PHP 8.1 or higher
- Composer
- MySQL or PostgreSQL
- Node.js (for frontend)
- Google Cloud Console account

## Step 1: Google Cloud Console Setup

### 1.1 Create a New Project

1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Click "Select a project" → "New Project"
3. Enter project name: "My OAuth App"
4. Click "Create"

### 1.2 Enable Google+ API

1. Navigate to "APIs & Services" → "Library"
2. Search for "Google+ API"
3. Click "Enable"

### 1.3 Configure OAuth Consent Screen

1. Go to "APIs & Services" → "OAuth consent screen"
2. Select "External" (for testing) or "Internal" (for organization)
3. Click "Create"

**Fill in required fields:**
- App name: `My OAuth App`
- User support email: `your-email@example.com`
- Developer contact: `your-email@example.com`

**Scopes:**
- Click "Add or Remove Scopes"
- Select:
  - `.../auth/userinfo.email`
  - `.../auth/userinfo.profile`
  - `openid`
- Click "Update"

**Test users (for External apps):**
- Add your email address
- Add any other test users

4. Click "Save and Continue"

### 1.4 Create OAuth Credentials

1. Go to "APIs & Services" → "Credentials"
2. Click "Create Credentials" → "OAuth client ID"
3. Application type: "Web application"
4. Name: "My OAuth App"

**Authorized JavaScript origins:**
```
http://localhost:3000
https://yourdomain.com
```

**Authorized redirect URIs:**
```
http://localhost:3000/auth/callback
https://yourdomain.com/auth/callback
```

5. Click "Create"
6. **Copy Client ID and Client Secret** (you'll need these)

**Example:**
```
Client ID: 123456789-abc123def456.apps.googleusercontent.com
Client Secret: GOCSPX-abc123def456ghi789
```

## Step 2: Laravel Backend Setup

### 2.1 Install Laravel

```bash
# Create new Laravel project
composer create-project laravel/laravel google-oauth-backend

cd google-oauth-backend
```

### 2.2 Install Dependencies

```bash
# Install required packages
composer require laravel/sanctum
composer require firebase/php-jwt
composer require guzzlehttp/guzzle
```

### 2.3 Configure Environment

```bash
# Copy .env.example to .env
cp .env.example .env

# Generate application key
php artisan key:generate
```

**Edit `.env`:**
```env
APP_NAME="Google OAuth App"
APP_ENV=local
APP_KEY=base64:generated-key-here
APP_DEBUG=true
APP_URL=http://localhost:8000

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=google_oauth_db
DB_USERNAME=root
DB_PASSWORD=your_password

# Google OAuth
GOOGLE_CLIENT_ID=123456789-abc123def456.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=GOCSPX-abc123def456ghi789
GOOGLE_REDIRECT_URI=http://localhost:3000/auth/callback

# Frontend URL (for CORS)
FRONTEND_URL=http://localhost:3000

# Sanctum
SANCTUM_STATEFUL_DOMAINS=localhost:3000
SESSION_DRIVER=cookie
```

### 2.4 Create Database

```bash
# MySQL
mysql -u root -p
CREATE DATABASE google_oauth_db;
exit;

# Or PostgreSQL
psql -U postgres
CREATE DATABASE google_oauth_db;
\q
```

### 2.5 Configure Sanctum

```bash
# Publish Sanctum configuration
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
```

**Edit `config/sanctum.php`:**
```php
'stateful' => explode(',', env('SANCTUM_STATEFUL_DOMAINS', 'localhost,localhost:3000')),

'expiration' => 60 * 24 * 7, // 7 days
```

### 2.6 Configure CORS

**Edit `config/cors.php`:**
```php
return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    
    'allowed_methods' => ['*'],
    
    'allowed_origins' => [
        'http://localhost:3000',
        env('FRONTEND_URL'),
    ],
    
    'allowed_origins_patterns' => [],
    
    'allowed_headers' => ['*'],
    
    'exposed_headers' => [],
    
    'max_age' => 0,
    
    'supports_credentials' => true,
];
```

### 2.7 Run Migrations

```bash
# Run migrations
php artisan migrate

# Verify tables created
php artisan tinker
>>> \DB::table('users')->count();
```

### 2.8 Start Development Server

```bash
# Start Laravel server
php artisan serve

# Server running at: http://localhost:8000
```

**Test health endpoint:**
```bash
curl http://localhost:8000/api/health
```

## Step 3: Frontend Setup

### 3.1 Create Frontend Directory

```bash
# Create directory structure
mkdir -p frontend/public
cd frontend/public
```

### 3.2 Update Configuration

**Edit `frontend/public/app.js`:**

Find the CONFIG object and update:
```javascript
const CONFIG = {
    BACKEND_URL: 'http://localhost:8000',
    GOOGLE_CLIENT_ID: '123456789-abc123def456.apps.googleusercontent.com', // Your actual client ID
    GOOGLE_REDIRECT_URI: 'http://localhost:3000/auth/callback',
    GOOGLE_AUTH_URL: 'https://accounts.google.com/o/oauth2/v2/auth',
    SCOPES: [
        'openid',
        'https://www.googleapis.com/auth/userinfo.email',
        'https://www.googleapis.com/auth/userinfo.profile'
    ].join(' '),
};
```

### 3.3 Serve Frontend

**Option 1: Python HTTP Server**
```bash
cd frontend/public
python -m http.server 3000

# Or Python 2
python -m SimpleHTTPServer 3000
```

**Option 2: Node.js HTTP Server**
```bash
# Install http-server globally
npm install -g http-server

# Serve
cd frontend/public
http-server -p 3000
```

**Option 3: PHP Built-in Server**
```bash
cd frontend/public
php -S localhost:3000
```

**Access:** http://localhost:3000

## Step 4: Testing the Flow

### 4.1 Test Backend Health

```bash
curl http://localhost:8000/api/health
```

**Expected response:**
```json
{
  "status": "ok",
  "timestamp": "2024-01-01T12:00:00.000000Z"
}
```

### 4.2 Test OAuth Redirect URL Generation

```bash
curl http://localhost:8000/api/auth/google/redirect
```

**Expected response:**
```json
{
  "url": "https://accounts.google.com/o/oauth2/v2/auth?client_id=...",
  "state": "random-state-string"
}
```

### 4.3 Test Complete Flow

1. Open browser: http://localhost:3000
2. Click "Sign in with Google"
3. Select Google account
4. Grant permissions
5. Should redirect back and show profile

### 4.4 Test Protected API

**Get user profile:**
```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
     http://localhost:8000/api/profile
```

**Get orders:**
```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
     http://localhost:8000/api/orders
```

## Step 5: Troubleshooting

### Issue: "redirect_uri_mismatch"

**Error:**
```
Error 400: redirect_uri_mismatch
```

**Solution:**
1. Check Google Console → Credentials → Your OAuth Client
2. Verify redirect URI exactly matches: `http://localhost:3000/auth/callback`
3. No trailing slash
4. Correct protocol (http vs https)
5. Correct port

### Issue: "invalid_client"

**Error:**
```json
{
  "error": "invalid_client"
}
```

**Solution:**
1. Verify GOOGLE_CLIENT_ID in `.env`
2. Verify GOOGLE_CLIENT_SECRET in `.env`
3. Check for extra spaces or quotes
4. Ensure OAuth client is enabled in Google Console

### Issue: CORS Error

**Error:**
```
Access to fetch at 'http://localhost:8000/api/auth/google/callback' 
from origin 'http://localhost:3000' has been blocked by CORS policy
```

**Solution:**
1. Check `config/cors.php` includes `http://localhost:3000`
2. Verify `FRONTEND_URL` in `.env`
3. Clear Laravel config cache: `php artisan config:clear`
4. Restart Laravel server

### Issue: "Unauthenticated" on Protected Routes

**Error:**
```json
{
  "message": "Unauthenticated."
}
```

**Solution:**
1. Verify token is being sent: `Authorization: Bearer {token}`
2. Check token hasn't expired
3. Verify Sanctum middleware is applied
4. Check `SANCTUM_STATEFUL_DOMAINS` in `.env`

### Issue: Token Not Stored

**Problem:** User logged in but token not persisting

**Solution:**
1. Check browser console for errors
2. Verify localStorage is enabled
3. Check if token is returned from backend
4. Verify frontend is storing token correctly

### Issue: "Invalid ID Token"

**Error:**
```
Invalid ID token: Failed to decode
```

**Solution:**
1. Verify `firebase/php-jwt` is installed
2. Check Google's public keys are accessible
3. Verify system time is correct (JWT validation is time-sensitive)
4. Check token hasn't expired

## Step 6: Production Deployment

### 6.1 Update Google Console

1. Add production redirect URI:
   ```
   https://yourdomain.com/auth/callback
   ```

2. Add production JavaScript origin:
   ```
   https://yourdomain.com
   ```

### 6.2 Update Environment Variables

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

GOOGLE_REDIRECT_URI=https://yourdomain.com/auth/callback

FRONTEND_URL=https://yourdomain.com
```

### 6.3 Security Checklist

- [ ] Use HTTPS everywhere
- [ ] Set `APP_DEBUG=false`
- [ ] Rotate `APP_KEY`
- [ ] Use strong database password
- [ ] Enable rate limiting
- [ ] Configure firewall
- [ ] Set up SSL certificate
- [ ] Enable security headers
- [ ] Configure CSP
- [ ] Set up monitoring

### 6.4 Optimize Laravel

```bash
# Cache configuration
php artisan config:cache

# Cache routes
php artisan route:cache

# Cache views
php artisan view:cache

# Optimize autoloader
composer install --optimize-autoloader --no-dev
```

## Step 7: Monitoring & Logging

### 7.1 Configure Logging

**Edit `config/logging.php`:**
```php
'channels' => [
    'oauth' => [
        'driver' => 'daily',
        'path' => storage_path('logs/oauth.log'),
        'level' => 'info',
        'days' => 14,
    ],
],
```

**Use in code:**
```php
Log::channel('oauth')->info('User authenticated', [
    'user_id' => $user->id,
    'ip' => $request->ip(),
]);
```

### 7.2 Monitor Key Metrics

- Authentication success rate
- Token exchange failures
- API response times
- Error rates
- Unusual access patterns

### 7.3 Set Up Alerts

- Multiple failed authentication attempts
- Unusual geographic access
- Token reuse attempts
- High error rates

## Useful Commands

```bash
# Clear all caches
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

# Create migration
php artisan make:migration create_table_name

# Create controller
php artisan make:controller ControllerName

# Create model
php artisan make:model ModelName
```

## Next Steps

1. Implement refresh token rotation
2. Add email verification
3. Implement 2FA
4. Add user profile management
5. Implement role-based access control
6. Add API rate limiting per user
7. Implement audit logging
8. Add webhook notifications
9. Implement token revocation UI
10. Add OAuth provider management (Facebook, GitHub, etc.)

