# Deployment Guide: Sitemap & Host Consistency Fix

## Overview
This deployment fixes two issues:
1. Sitemap `lastmod` dates now output in W3C/ISO-8601 format instead of raw MySQL datetime
2. All URLs (sitemap, canonical tags, robots.txt, OG tags) now consistently use the canonical host `https://www.e7lal.com`
3. Added 301 redirect from non-www (e7lal.com) to www (www.e7lal.com)

## Pre-Deployment Checklist

### 1. Verify Current APP_URL
On the EC2 server, check the current APP_URL setting:
```bash
cd /var/www/e7lal
grep APP_URL .env
```

**Expected:** `APP_URL=https://www.e7lal.com` (with www)

If it's not set correctly, update it:
```bash
# Edit .env file
sudo nano .env
# Change APP_URL to: APP_URL=https://www.e7lal.com
# Save and exit (Ctrl+X, Y, Enter)
```

### 2. Verify Cloudflare Settings (if applicable)
- Ensure Cloudflare is NOT doing www/non-www redirects (let the app handle it)
- Verify SSL/TLS mode is set to "Full (strict)" or "Full"
- Check that "Always Use HTTPS" is enabled

## Deployment Steps

Execute these commands on the EC2 server as the apache user:

```bash
# Navigate to application directory
cd /var/www/e7lal

# 1. Pull the latest code
sudo git pull origin main

# 2. Clear all caches (run as apache user)
sudo -u apache php artisan config:clear
sudo -u apache php artisan cache:clear
sudo -u apache php artisan view:clear
sudo -u apache php artisan route:clear

# 3. Optimize for production (run as apache user)
sudo -u apache php artisan config:cache
sudo -u apache php artisan route:cache
sudo -u apache php artisan view:cache

# 4. Restart queue workers if running (run as apache user)
sudo -u apache php artisan queue:restart

# 5. Restart web server (if needed)
sudo systemctl restart httpd
# OR if using Apache:
# sudo systemctl restart apache2
```

## Post-Deployment Verification

### 1. Test Sitemap Date Format
```bash
# Check that lastmod dates are in ISO-8601 format
curl -s https://www.e7lal.com/sitemap.xml | grep -A 2 "/cars</loc>" | head -6
```

**Expected output:**
```xml
<loc>https://www.e7lal.com/cars</loc>
<lastmod>2026-12-07T04:32:29+00:00</lastmod>
<changefreq>daily</changefreq>
```

### 2. Test Non-WWW Redirect
```bash
# Should redirect to www version
curl -I https://e7lal.com
```

**Expected:** HTTP 301 redirect to `https://www.e7lal.com/`

### 3. Verify robots.txt
```bash
curl -s https://www.e7lal.com/robots.txt
```

**Expected to include:**
```
Sitemap: https://www.e7lal.com/sitemap.xml
```

### 4. Check Blog Post Canonical URLs
Visit a blog post and view source, verify:
- `<link rel="canonical" href="https://www.e7lal.com/blog/...">` (with www)
- `<meta property="og:url" content="https://www.e7lal.com/blog/...">` (with www)

### 5. Test All Redirects
```bash
# Test non-www redirect (should return 301)
curl -I https://e7lal.com/

# Test www (should return 200)
curl -I https://www.e7lal.com/

# Test www blog (should return 200)
curl -I https://www.e7lal.com/blog
```

## Changes Made

### Files Modified

1. **app/Http/Controllers/SitemapController.php**
   - Fixed `Car::max('updated_at')` to parse through Carbon and output ISO-8601
   - Fixed `BlogPost::published()->max('updated_at')` to parse through Carbon and output ISO-8601

2. **app/Http/Middleware/DomainRedirectMiddleware.php**
   - Added 301 redirect from `e7lal.com` to `www.e7lal.com`
   - Preserves query strings and paths in redirect
   - Skips redirect for localhost and IP addresses (development safety)

3. **public/robots.txt**
   - Changed Sitemap line from `https://e7lal.com/sitemap.xml` to `https://www.e7lal.com/sitemap.xml`

4. **.env.example**
   - Added comment noting production APP_URL must include www

### Canonical Host Decision
The canonical host is **`https://www.e7lal.com`** (with www) based on:
- Existing DomainRedirectMiddleware redirects Railway to www version
- Earlier audits recommended 301 non-www → www
- Best practice for consistency

## Important Notes

### APP_URL Configuration
- **Critical:** The `.env` file on the server MUST have `APP_URL=https://www.e7lal.com`
- Laravel's `url()` and `route()` helpers use this for absolute URLs
- All sitemap URLs, canonical tags, and OG URLs will use this base

### Cloudflare Considerations
- If using Cloudflare, ensure it's NOT set to redirect non-www → www (let the app do it)
- This prevents double-redirect issues
- The app-level redirect ensures proper 301 status codes for SEO

### Redirect Loop Prevention
- The middleware checks for `localhost` and IP addresses
- It won't redirect if already on `www.e7lal.com`
- Safe to test locally without triggering redirects

### Apache User Requirement
- Artisan commands MUST run as `sudo -u apache` on the production server
- This ensures cache files have correct ownership
- Running as root can cause permission issues

## Rollback Plan

If issues occur after deployment:

```bash
cd /var/www/e7lal

# Revert to previous commit
sudo git reset --hard HEAD~1

# Clear and rebuild caches
sudo -u apache php artisan config:clear
sudo -u apache php artisan cache:clear
sudo -u apache php artisan view:clear
sudo -u apache php artisan route:clear
sudo -u apache php artisan config:cache
sudo -u apache php artisan route:cache
sudo -u apache php artisan view:cache

# Restart web server
sudo systemctl restart httpd
```

## Testing Checklist

After deployment, verify:
- [ ] Sitemap dates are in ISO-8601 format (not raw MySQL datetime)
- [ ] All sitemap URLs use `https://www.e7lal.com` (with www)
- [ ] robots.txt Sitemap line uses `https://www.e7lal.com/sitemap.xml`
- [ ] Non-www redirects to www with 301 status
- [ ] Blog post canonical URLs include www
- [ ] Blog post OG URLs include www
- [ ] No redirect loops occur
- [ ] Local development still works (no redirects on localhost)

## Support

If any issues occur during deployment, check:
1. Apache error logs: `sudo tail -100 /var/log/httpd/error_log`
2. Laravel logs: `sudo tail -100 /var/www/e7lal/storage/logs/laravel.log`
3. File permissions: `ls -la /var/www/e7lal/storage/framework/cache`
