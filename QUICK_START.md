# Quick Start Guide

## Current Status

✅ Dependencies installed
✅ .env file created
⚠️ Need to complete Laravel setup

## Option 1: Use Existing XAMPP/Laravel Installation (Recommended)

Since you're using XAMPP, the easiest way is to:

### 1. Copy Files to Existing Laravel Project

```bash
# If you have an existing Laravel 10 project
# Copy our files into it:

# Copy controllers
cp -r backend/app/Http/Controllers/* your-laravel/app/Http/Controllers/
cp -r backend/app/Services/* your-laravel/app/Services/

# Copy routes
cp backend/routes/api.php your-laravel/routes/api.php

# Copy config
cp backend/config/services.php your-laravel/config/services.php

# Copy migration
cp backend/database/migrations/* your-laravel/database/migrations/

# Update .env with Google credentials
```

### 2. Install Required Packages

```bash
cd your-laravel
composer require laravel/sanctum firebase/php-jwt
```

### 3. Configure and Run

```bash
# Update .env
GOOGLE_CLIENT_ID=your-client-id
GOOGLE_CLIENT_SECRET=your-secret
GOOGLE_REDIRECT_URI=http://localhost:3000/auth/callback
FRONTEND_URL=http://localhost:3000

# Run migrations
php artisan migrate

# Start server
php artisan serve
```

## Option 2: Create Fresh Laravel Project

### 1. Create New Laravel Project

```bash
cd D:\xampp\htdocs\CRM\swagger
composer create-project laravel/laravel google-oauth-backend
cd google-oauth-backend
```

### 2. Copy Our Implementation

```bash
# Copy from our backend folder to the new project
# Then follow steps from Option 1
```

## Option 3: Complete Current Setup (Advanced)

We need to create several more Laravel files. Here's what's needed:

### Required Files:
- ✅ bootstrap/app.php
- ✅ public/index.php
- ✅ artisan
- ✅ app/Http/Kernel.php
- ⚠️ app/Console/Kernel.php
- ⚠️ app/Exceptions/Handler.php
- ⚠️ app/Providers/* (5-6 files)
- ⚠️ storage/* (multiple directories)
- ⚠️ config/* (20+ files)

This would take significant time to set up manually.

## Recommended Approach

**Use Option 1 or 2** - They're much faster and you'll have a working system in minutes!

## Quick Test

Once set up, test with:

```bash
# Backend
curl http://localhost:8000/api/health

# Frontend (in another terminal)
cd frontend/public
python -m http.server 3000
# Then open http://localhost:3000
```

## Need Help?

1. Check `docs/SETUP_GUIDE.md` for detailed instructions
2. Check `docs/QUICK_REFERENCE.md` for commands
3. Check `CHECKLIST.md` to track progress

## Google OAuth Setup

Don't forget to:
1. Go to https://console.cloud.google.com/
2. Create OAuth credentials
3. Add redirect URI: `http://localhost:3000/auth/callback`
4. Copy Client ID and Secret to .env

