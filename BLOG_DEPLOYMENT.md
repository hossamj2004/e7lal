# Blog Feature - Deployment Guide

This document provides the exact deployment steps for the EC2 server.

## Deployment Steps

Execute these commands on the EC2 server (`/var/www/e7lal`):

```bash
# 1. Pull the latest code
git pull origin main

# 2. Install any new dependencies
composer install --no-dev --optimize-autoloader

# 3. Run the new migration
php artisan migrate --force

# 4. Clear caches
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear

# 5. Optimize for production
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 6. Restart queue workers (if any)
php artisan queue:restart

# 7. (Optional) Seed the placeholder draft post
php artisan db:seed --class=BlogPostSeeder
```

## Post-Deployment Verification

1. Visit https://e7lal.com/blog - should show blog index page
2. Visit https://e7lal.com/sitemap.xml - should show sitemap with blog URLs
3. Check https://e7lal.com/robots.txt - should include sitemap reference
4. Login to admin panel → المدونة (Blog) to manage posts

## Managing Blog Posts

### Via Admin Panel
- Go to `/admin/blog` in the admin panel
- Create, edit, and publish posts
- Posts can be saved as drafts or published immediately

### Via Markdown Files (Git Workflow)
1. Create `.md` files in `resources/posts/` with YAML front matter:

```markdown
---
title: عنوان المقال
slug: article-slug
excerpt: مقتطف قصير
cover_image: https://example.com/image.jpg
meta_title: عنوان SEO
meta_description: وصف SEO
status: draft
published_at: 2026-12-07 10:00:00
---

محتوى المقال هنا...
```

2. Commit and push the markdown files
3. Run on server: `php artisan blog:import`

## Features Added

### 1. Blog System
- Database table: `blog_posts`
- Public routes: `/blog` (index) and `/blog/{slug}` (post page)
- Admin CRUD interface at `/admin/blog`
- Arabic-friendly with RTL support
- SEO meta tags and Open Graph tags
- Mobile-friendly responsive design

### 2. Blog Post Management
- Admin panel integration (new "المدونة" menu item)
- Create/edit/delete posts
- Draft and published statuses
- Scheduled publishing with `published_at`
- Auto-generate slugs from titles
- Import from markdown files via artisan command

### 3. SEO Enhancements
- Dynamic `/sitemap.xml` with:
  - Homepage and static pages
  - All car listings (available, reserved, and sold)
  - Blog index and all published posts
  - Proper lastmod dates and priorities
- Updated `robots.txt` with:
  - Sitemap reference
  - Disallow rules for admin/auth pages
- Noindex meta tags on login, register, and dashboard pages

### 4. Blog Post Pages
- Reading time calculation
- Related cars from inventory
- CTA buttons linking to swap form and cars page
- Related posts section
- Proper Arabic date formatting
- Cover images support

## Files Modified/Created

### New Files
- `app/Models/BlogPost.php`
- `app/Http/Controllers/BlogController.php`
- `app/Http/Controllers/Admin/AdminBlogPostController.php`
- `app/Http/Controllers/SitemapController.php`
- `app/Console/Commands/ImportBlogPosts.php`
- `database/migrations/2026_12_07_041921_create_blog_posts_table.php`
- `database/seeders/BlogPostSeeder.php`
- `resources/views/blog/index.blade.php`
- `resources/views/blog/show.blade.php`
- `resources/views/admin/blog/index.blade.php`
- `resources/views/admin/blog/create.blade.php`
- `resources/views/admin/blog/edit.blade.php`
- `resources/views/sitemap.blade.php`
- `resources/posts/example-post.md` (example markdown)

### Modified Files
- `routes/web.php` - Added blog and sitemap routes
- `resources/views/layouts/app.blade.php` - Added blog nav link and @stack('meta')
- `resources/views/layouts/dashboard.blade.php` - Added blog link to admin sidebar, noindex meta
- `resources/views/auth/login.blade.php` - Added noindex meta
- `resources/views/auth/register.blade.php` - Added noindex meta
- `public/robots.txt` - Added sitemap and disallow rules
- `database/migrations/2026_01_16_000002_migrate_tasks_to_dynamic_columns.php` - Fixed SQLite compatibility

## Notes

- The placeholder draft post from the seeder will NOT appear on the public blog (status = 'draft')
- Only posts with status='published' and published_at <= now() are visible
- All existing functionality (cars, exchange requests, offers) remains unchanged
- No destructive migrations - all changes are additive
