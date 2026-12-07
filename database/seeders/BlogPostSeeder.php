<?php

namespace Database\Seeders;

use App\Models\BlogPost;
use Illuminate\Database\Seeder;

class BlogPostSeeder extends Seeder
{
    public function run(): void
    {
        BlogPost::create([
            'title' => '[نموذج] دليل شراء السيارات المستعملة - قريباً',
            'slug' => 'sample-draft-post',
            'excerpt' => 'هذا مقال نموذجي في وضع المسودة - لن يظهر للزوار',
            'body' => "هذا مقال نموذجي يوضح كيفية استخدام نظام المدونة.\n\nيمكنك حذف هذا المقال من لوحة التحكم.\n\nلإضافة مقالات حقيقية:\n1. استخدم واجهة الإدارة على /admin/blog\n2. أو ضع ملفات .md في resources/posts/ ثم نفذ الأمر:\n   php artisan blog:import",
            'cover_image' => null,
            'meta_title' => '[نموذج] دليل شراء السيارات المستعملة',
            'meta_description' => 'مقال نموذجي - في وضع المسودة',
            'status' => 'draft',
            'published_at' => null,
        ]);
    }
}
