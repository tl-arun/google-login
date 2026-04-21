/**
 * Google OAuth Frontend Implementation
 * 
 * This file handles:
 * 1. Initiating Google OAuth flow
 * 2. Handling OAuth callback
 * 3. Storing and using application tokens
 * 4. Making authenticated API requests
 */

// Configuration
const CONFIG = {
    BACKEND_URL: 'http://localhost:8000',
    GOOGLE_CLIENT_ID: '123456789.apps.googleusercontent.com', // Replace with your client ID
    GOOGLE_REDIRECT_URI: 'http://localhost:3000/auth/callback',
    GOOGLE_AUTH_URL: 'https://accounts.google.com/o/oauth2/v2/auth',
    SCOPES: [
        'openid',
        'https://www.googleapis.com/auth/userinfo.email',
        'https://www.googleapis.com/auth/userinfo.profile'
    ].join(' '),
};

// DOM Elements
const loginSection = document.getElementById('loginSection');
const profileSection = document.getElementById('profileSection');
const loadingSection = document.getElementById('loadingSection');
const errorMessage = document.getElementById('errorMessage');
const loginBtn = document.getElementById('loginBtn');
const logoutBtn = document.getElementById('logoutBtn');
const fetchProfileBtn = document.getElementById('fetchProfileBtn');
const fetchOrdersBtn = document.getElementById('fetchOrdersBtn');
const userAvatar = document.getElementById('userAvatar');
const userName = document.getElementById('userName');
const userEmail = document.getElementById('userEmail');
const apiResponse = document.getElementById('apiResponse');

// Utility Functions
function generateRandomState() {
    const array = new Uint8Array(32);
    crypto.getRandomValues(array);
    return Array.from(array, byte => byte.toString(16).padStart(2, '0')).join('');
}

function showSection(section) {
    loginSection.classList.remove('active');
    profileSection.classList.remove('active');
    loadingSection.style.display = 'none';
    
    if (section === 'login') {
        loginSection.classList.add('active');
    } else if (section === 'profile') {
        profileSection.classList.add('active');
    } else if (section === 'loading') {
        loadingSection.style.display = 'block';
    }
}

function showError(message) {
    errorMessage.innerHTML = `<div class="error">${message}</div>`;
    setTimeout(() => {
        errorMessage.innerHTML = '';
    }, 5000);
}

function getToken() {
    return localStorage.getItem('app_token');
}

function setToken(token) {
    localStorage.setItem('app_token', token);
}

function removeToken() {
    localStorage.removeItem('app_token');
}

function setUserData(user) {
    localStorage.setItem('user_data', JSON.stringify(user));
}

function getUserData() {
    const data = localStorage.getItem('user_data');
    return data ? JSON.parse(data) : null;
}

function removeUserData() {
    localStorage.removeItem('user_data');
}

// OAuth Functions
function initiateGoogleLogin() {
    console.log('Initiating Google OAuth flow...');
    
    // Generate and store state for CSRF protection
    const state = generateRandomState();
    sessionStorage.setItem('oauth_state', state);
    
    // Build Google OAuth URL
    const params = new URLSearchParams({
        client_id: CONFIG.GOOGLE_CLIENT_ID,
        redirect_uri: CONFIG.GOOGLE_REDIRECT_URI,
        response_type: 'code',
        scope: CONFIG.SCOPES,
        state: state,
        access_type: 'offline',
        prompt: 'consent',
    });
    
    const authUrl = `${CONFIG.GOOGLE_AUTH_URL}?${params.toString()}`;
    
    console.log('Redirecting to Google:', authUrl);
    
    // Redirect to Google
    window.location.href = authUrl;
}

async function handleOAuthCallback() {
    console.log('Handling OAuth callback...');
    showSection('loading');
    
    // Parse URL parameters
    const urlParams = new URLSearchParams(window.location.search);
    const code = urlParams.get('code');
    const state = urlParams.get('state');
    const error = urlParams.get('error');
    
    // Check for errors
    if (error) {
        console.error('OAuth error:', error);
        showError(`Authentication failed: ${error}`);
        showSection('login');
        // Clean URL
        window.history.replaceState({}, document.title, '/');
        return;
    }
    
    // Validate state (CSRF protection)
    const storedState = sessionStorage.getItem('oauth_state');
    if (state !== storedState) {
        console.error('State mismatch:', { received: state, stored: storedState });
        showError('Invalid state parameter. Possible CSRF attack.');
        showSection('login');
        window.history.replaceState({}, document.title, '/');
        return;
    }
    
    // Clear state
    sessionStorage.removeItem('oauth_state');
    
    if (!code) {
        showError('No authorization code received');
        showSection('login');
        window.history.replaceState({}, document.title, '/');
        return;
    }
    
    console.log('Authorization code received:', code.substring(0, 20) + '...');
    
    try {
        // Send code to backend
        console.log('Sending code to backend...');
        const response = await fetch(`${CONFIG.BACKEND_URL}/api/auth/google/callback`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
            body: JSON.stringify({ code }),
        });
        
        const data = await response.json();
        console.log('Backend response:', data);
        
        if (!response.ok) {
            throw new Error(data.message || 'Authentication failed');
        }
        
        // Store token and user data
        setToken(data.data.token);
        setUserData(data.data.user);
        
        console.log('Authentication successful!');
        
        // Display user profile
        displayUserProfile(data.data.user);
        
        // Clean URL
        window.history.replaceState({}, document.title, '/');
        
    } catch (error) {
        console.error('Authentication error:', error);
        showError(error.message);
        showSection('login');
        window.history.replaceState({}, document.title, '/');
    }
}

function displayUserProfile(user) {
    userName.textContent = user.name;
    userEmail.textContent = user.email;
    userAvatar.src = user.avatar || 'https://via.placeholder.com/100';
    showSection('profile');
}

async function fetchProfile() {
    const token = getToken();
    if (!token) {
        showError('Not authenticated');
        return;
    }
    
    try {
        console.log('Fetching profile...');
        const response = await fetch(`${CONFIG.BACKEND_URL}/api/profile`, {
            method: 'GET',
            headers: {
                'Authorization': `Bearer ${token}`,
                'Accept': 'application/json',
            },
        });
        
        const data = await response.json();
        
        if (!response.ok) {
            throw new Error(data.message || 'Failed to fetch profile');
        }
        
        console.log('Profile data:', data);
        apiResponse.style.display = 'block';
        apiResponse.textContent = JSON.stringify(data, null, 2);
        
    } catch (error) {
        console.error('Error fetching profile:', error);
        showError(error.message);
        
        if (error.message.includes('Unauthenticated')) {
            logout();
        }
    }
}

async function fetchOrders() {
    const token = getToken();
    if (!token) {
        showError('Not authenticated');
        return;
    }
    
    try {
        console.log('Fetching orders...');
        const response = await fetch(`${CONFIG.BACKEND_URL}/api/orders`, {
            method: 'GET',
            headers: {
                'Authorization': `Bearer ${token}`,
                'Accept': 'application/json',
            },
        });
        
        const data = await response.json();
        
        if (!response.ok) {
            throw new Error(data.message || 'Failed to fetch orders');
        }
        
        console.log('Orders data:', data);
        apiResponse.style.display = 'block';
        apiResponse.textContent = JSON.stringify(data, null, 2);
        
    } catch (error) {
        console.error('Error fetching orders:', error);
        showError(error.message);
        
        if (error.message.includes('Unauthenticated')) {
            logout();
        }
    }
}

async function logout() {
    const token = getToken();
    
    if (token) {
        try {
            // Call logout endpoint
            await fetch(`${CONFIG.BACKEND_URL}/api/auth/logout`, {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${token}`,
                    'Accept': 'application/json',
                },
            });
        } catch (error) {
            console.error('Logout error:', error);
        }
    }
    
    // Clear local storage
    removeToken();
    removeUserData();
    
    // Show login section
    showSection('login');
    apiResponse.style.display = 'none';
    
    console.log('Logged out successfully');
}

// Event Listeners
loginBtn.addEventListener('click', initiateGoogleLogin);
logoutBtn.addEventListener('click', logout);
fetchProfileBtn.addEventListener('click', fetchProfile);
fetchOrdersBtn.addEventListener('click', fetchOrders);

// Initialize app
function init() {
    console.log('Initializing app...');
    
    // Check if we're on callback URL
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('code') || urlParams.has('error')) {
        handleOAuthCallback();
        return;
    }
    
    // Check if user is already logged in
    const token = getToken();
    const userData = getUserData();
    
    if (token && userData) {
        console.log('User already authenticated');
        displayUserProfile(userData);
    } else {
        showSection('login');
    }
}

// Start the app
init();
