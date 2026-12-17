# Security Policy

## Supported Versions

| Version | Supported          |
| ------- | ------------------ |
| 1.x.x   | ✅ Yes             |
| < 1.0   | ❌ No              |

## Reporting a Vulnerability

**Please do not report security vulnerabilities through public GitHub issues.**

If you discover a security vulnerability in Anvil Framework, please report it responsibly:

### Preferred Method: GitHub Security Advisories
1. Go to the [Security tab](https://github.com/heydar/anvil/security) of this repository
2. Click "Report a vulnerability"
3. Fill in the details

### Alternative: Email
Send details to: **security@anvil-framework.ir**

### What to Include
- Description of the vulnerability
- Steps to reproduce
- Potential impact
- Affected versions
- Any suggested fixes (if you have them)

## Response Timeline

- **Acknowledgment**: Within 48 hours
- **Initial Assessment**: Within 5 business days
- **Fix Development**: Depends on severity (typically 7-30 days)
- **Release**: As soon as fix is verified

## Security Features in Anvil

### Built-in Protections
- **SQL Injection**: All database queries use prepared statements (PDO)
- **XSS**: Twig auto-escaping enabled by default (`autoescape: 'html'`)
- **CSRF**: Token-based protection for forms and AJAX requests
- **Rate Limiting**: Configurable rate limiter for login, API, and custom endpoints
- **Session Security**: 
  - HttpOnly cookies
  - Secure cookies (HTTPS only)
  - SameSite protection (Lax by default)
  - Optional encryption (AES-256-CBC with HMAC-SHA256)
  - Session regeneration on login
- **Password Security**: 
  - bcrypt with configurable cost (default: 12)
  - Timing attack protection using dummy hash verification
- **RBAC**: Role and permission based access control

### Security Headers (via .htaccess)
- `X-Content-Type-Options: nosniff`
- `X-XSS-Protection: 1; mode=block`

### Recommended Production Configuration

```env
# .env production settings
APP_DEBUG=false
APP_ENV=production

# Session
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true
SESSION_DRIVER=database  # or redis for clustering

# Database
DB_PASSWORD=strong_random_password

# Encryption
APP_KEY=base64:your_32_char_random_key_here

# HTTPS
# Ensure your web server terminates TLS
```

## Known Security Considerations

### File Uploads
- Validate file types on both client and server side
- Store uploads outside web root when possible
- Use `Storage` facade with proper visibility settings

### Mass Assignment
- Always define `$fillable` or `$guarded` on Models
- Use `forceFill()` only when explicitly needed

### Raw Queries
- Avoid raw SQL when possible
- If needed, use parameter binding: `$db->raw("SELECT * FROM users WHERE id = ?", [$id])`

### Debug Mode
- **Never enable `APP_DEBUG=true` in production**
- Debug mode exposes stack traces and environment details

## Security Best Practices for Developers

1. **Keep dependencies updated**: `composer update` regularly
2. **Use HTTPS everywhere**: Configure your web server for TLS
3. **Rotate secrets**: APP_KEY, database passwords, API keys
4. **Limit database permissions**: Use least-privilege database users
5. **Monitor logs**: Check `Storage/logs/` for suspicious activity
6. **Backup regularly**: Test your backup restoration process

## Security Audit Checklist

Before deploying to production:

- [ ] `APP_DEBUG=false`
- [ ] `APP_KEY` set to random 32-char string
- [ ] `SESSION_SECURE_COOKIE=true`
- [ ] `SESSION_ENCRYPT=true` (recommended)
- [ ] Strong database password
- [ ] HTTPS configured on web server
- [ ] File permissions: `Storage/` writable, others read-only
- [ ] `.env` not in version control
- [ ] Error reporting configured for production (log only, no display)
- [ ] Rate limiting enabled on auth endpoints
- [ ] Backup strategy implemented

## Vulnerability Disclosure Policy

We follow **Coordinated Vulnerability Disclosure**:

1. Researcher reports vulnerability privately
2. We acknowledge and assess
3. We develop and test fix
4. We release patch (with CVE if applicable)
5. Public disclosure after users have time to update

We credit researchers who report vulnerabilities responsibly (unless they prefer anonymity).

## Security Resources

- [OWASP Top 10](https://owasp.org/www-project-top-ten/)
- [PHP Security Guide](https://phpsec.org/)
- [MITRE CVE Database](https://cve.mitre.org/)

---

**Last Updated**: 2024
**Contact**: security@anvil-framework.ir