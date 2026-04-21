# Contributing Guide

Thank you for your interest in contributing to this Google OAuth implementation project!

## Project Goals

This project aims to:
1. Provide a complete, production-ready OAuth 2.0 implementation
2. Offer deep understanding through comprehensive documentation
3. Prepare developers for senior-level interviews
4. Serve as a reference implementation
5. Teach security best practices

## How to Contribute

### 1. Documentation Improvements

**What we need:**
- Clarifications of complex concepts
- Additional examples
- Corrections of errors or typos
- Translations to other languages
- Additional diagrams

**How to contribute:**
1. Fork the repository
2. Edit the relevant `.md` file in `/docs`
3. Submit a pull request with clear description
4. Reference specific sections improved

### 2. Code Improvements

**What we need:**
- Bug fixes
- Performance optimizations
- Additional features (with documentation)
- Better error handling
- Code comments improvements

**How to contribute:**
1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Add/update tests if applicable
5. Update documentation
6. Submit a pull request

**Code standards:**
- Follow PSR-12 for PHP
- Use meaningful variable names
- Add comprehensive comments
- Include type hints
- Handle errors gracefully

### 3. Additional Features

**Ideas for new features:**
- Refresh token automation
- Multiple OAuth providers (Facebook, GitHub, etc.)
- 2FA implementation
- Admin dashboard
- User management UI
- Email verification
- Password reset
- Role-based access control
- API rate limiting per user
- Webhook notifications

**Before implementing:**
1. Open an issue to discuss the feature
2. Get feedback from maintainers
3. Ensure it aligns with project goals
4. Plan the implementation
5. Document thoroughly

### 4. Testing

**What we need:**
- Unit tests
- Integration tests
- End-to-end tests
- Performance tests
- Security tests

**How to contribute:**
1. Add PHPUnit tests for backend
2. Add Jest tests for frontend
3. Document test scenarios
4. Ensure tests pass
5. Submit pull request

### 5. Examples and Tutorials

**What we need:**
- Video tutorials
- Blog posts
- Use case examples
- Integration examples
- Deployment guides

**How to contribute:**
1. Create your content
2. Link to this repository
3. Submit a pull request to add link to README
4. Share on social media

## Contribution Guidelines

### Documentation

**Style:**
- Use clear, concise language
- Include code examples
- Add diagrams where helpful
- Explain "why" not just "how"
- Use proper markdown formatting

**Structure:**
- Start with overview
- Break into sections
- Use headings appropriately
- Include table of contents for long docs
- End with summary

**Code examples:**
```php
// ✅ Good: Clear, commented, complete
public function handleCallback(Request $request): JsonResponse
{
    // Validate request
    $request->validate(['code' => 'required|string']);
    
    // Exchange code for tokens
    $tokens = $this->googleService->exchangeCodeForTokens($code);
    
    return response()->json(['success' => true]);
}

// ❌ Bad: Unclear, no comments, incomplete
public function callback($r) {
    $t = $this->svc->get($r->code);
    return $t;
}
```

### Code

**PHP (Backend):**
```php
// ✅ Good
/**
 * Exchange authorization code for tokens
 * 
 * @param string $code Authorization code from Google
 * @return array Token response
 * @throws Exception If exchange fails
 */
public function exchangeCodeForTokens(string $code): array
{
    Log::info('Exchanging code for tokens');
    
    $response = Http::asForm()->post($this->tokenUri, [
        'code' => $code,
        'client_id' => $this->clientId,
        'client_secret' => $this->clientSecret,
        'grant_type' => 'authorization_code',
    ]);
    
    if ($response->failed()) {
        Log::error('Token exchange failed', ['status' => $response->status()]);
        throw new Exception('Failed to exchange code');
    }
    
    return $response->json();
}
```

**JavaScript (Frontend):**
```javascript
// ✅ Good
/**
 * Handle OAuth callback
 * Extracts code from URL and sends to backend
 */
async function handleOAuthCallback() {
    try {
        const code = new URLSearchParams(window.location.search).get('code');
        
        if (!code) {
            throw new Error('No authorization code received');
        }
        
        const response = await fetch(`${CONFIG.BACKEND_URL}/api/auth/google/callback`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ code }),
        });
        
        if (!response.ok) {
            throw new Error('Authentication failed');
        }
        
        const data = await response.json();
        setToken(data.token);
        
    } catch (error) {
        console.error('OAuth callback error:', error);
        showError(error.message);
    }
}
```

### Commit Messages

**Format:**
```
<type>(<scope>): <subject>

<body>

<footer>
```

**Types:**
- `feat`: New feature
- `fix`: Bug fix
- `docs`: Documentation changes
- `style`: Code style changes (formatting)
- `refactor`: Code refactoring
- `test`: Adding tests
- `chore`: Maintenance tasks

**Examples:**
```
feat(auth): Add refresh token automation

Implement automatic token refresh when access token expires.
Includes background refresh and error handling.

Closes #123
```

```
docs(oauth): Clarify JWT validation process

Add more detailed explanation of signature verification
and include additional code examples.
```

```
fix(security): Validate state parameter correctly

Fix CSRF vulnerability by properly validating state parameter
in OAuth callback.

Security issue reported by @username
```

### Pull Request Process

1. **Before submitting:**
   - [ ] Code follows style guidelines
   - [ ] Comments added/updated
   - [ ] Documentation updated
   - [ ] Tests added/updated (if applicable)
   - [ ] All tests pass
   - [ ] No console errors
   - [ ] Commit messages are clear

2. **Submitting:**
   - Create descriptive title
   - Explain what and why
   - Reference related issues
   - Add screenshots if UI changes
   - Request review from maintainers

3. **After submitting:**
   - Respond to feedback
   - Make requested changes
   - Keep PR updated with main branch
   - Be patient and respectful

### Code Review

**As a reviewer:**
- Be constructive and respectful
- Explain reasoning for suggestions
- Approve if changes are good
- Request changes if needed
- Test the changes locally

**As a contributor:**
- Accept feedback gracefully
- Ask questions if unclear
- Make requested changes
- Explain your reasoning
- Thank reviewers

## Areas Needing Help

### High Priority
1. **Testing**: Add comprehensive test suite
2. **Security**: Security audit and improvements
3. **Performance**: Performance optimization
4. **Documentation**: Translations to other languages

### Medium Priority
1. **Features**: Refresh token automation
2. **Features**: Multiple OAuth providers
3. **Examples**: More use case examples
4. **Tutorials**: Video tutorials

### Low Priority
1. **UI**: Improve frontend design
2. **Admin**: Admin dashboard
3. **Analytics**: Usage analytics
4. **Monitoring**: Monitoring dashboard

## Questions?

- Open an issue for questions
- Tag with `question` label
- Be specific and clear
- Include relevant code/logs
- Be patient for response

## Code of Conduct

### Our Standards

**Positive behavior:**
- Using welcoming language
- Being respectful of differing viewpoints
- Gracefully accepting constructive criticism
- Focusing on what is best for the community
- Showing empathy towards others

**Unacceptable behavior:**
- Trolling, insulting/derogatory comments
- Public or private harassment
- Publishing others' private information
- Other conduct which could reasonably be considered inappropriate

### Enforcement

Instances of unacceptable behavior may be reported to project maintainers. All complaints will be reviewed and investigated promptly and fairly.

## Recognition

Contributors will be:
- Listed in CONTRIBUTORS.md
- Mentioned in release notes
- Credited in documentation
- Thanked publicly

## License

By contributing, you agree that your contributions will be licensed under the MIT License.

## Getting Started

1. **Fork the repository**
2. **Clone your fork**
   ```bash
   git clone https://github.com/your-username/google-oauth-laravel.git
   ```
3. **Create a branch**
   ```bash
   git checkout -b feature/your-feature-name
   ```
4. **Make your changes**
5. **Commit your changes**
   ```bash
   git commit -m "feat: Add your feature"
   ```
6. **Push to your fork**
   ```bash
   git push origin feature/your-feature-name
   ```
7. **Open a pull request**

## Resources

- [OAuth 2.0 RFC](https://tools.ietf.org/html/rfc6749)
- [OpenID Connect Spec](https://openid.net/specs/openid-connect-core-1_0.html)
- [Laravel Documentation](https://laravel.com/docs)
- [Laravel Sanctum](https://laravel.com/docs/10.x/sanctum)
- [Google OAuth Documentation](https://developers.google.com/identity/protocols/oauth2)

## Thank You!

Thank you for contributing to this project and helping others learn OAuth 2.0!

Your contributions make this project better for everyone.

---

**Happy Contributing! 🎉**

