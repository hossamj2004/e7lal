<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Car;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoMetaTagsTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_has_complete_seo_tags(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $html = $response->getContent();

        // Meta description
        $this->assertMatchesRegularExpression('/<meta name="description" content="[^"]{100,160}"/', $html);
        $descriptionCount = substr_count($html, 'name="description"');
        $this->assertEquals(1, $descriptionCount, 'Should have exactly one meta description tag');

        // Canonical URL
        $this->assertStringContainsString('<link rel="canonical" href="https://www.e7lal.com/">', $html);
        $canonicalCount = substr_count($html, 'rel="canonical"');
        $this->assertEquals(1, $canonicalCount, 'Should have exactly one canonical tag');

        // Open Graph tags
        $this->assertStringContainsString('<meta property="og:title" content="', $html);
        $this->assertStringContainsString('<meta property="og:description" content="', $html);
        $this->assertStringContainsString('<meta property="og:type" content="website">', $html);
        $this->assertStringContainsString('<meta property="og:url" content="https://www.e7lal.com/">', $html);
        $this->assertStringContainsString('<meta property="og:image" content="https://www.e7lal.com/imgs/logo.png">', $html);
        $this->assertStringContainsString('<meta property="og:locale" content="ar_EG">', $html);
        $ogTitleCount = substr_count($html, 'property="og:title"');
        $this->assertEquals(1, $ogTitleCount, 'Should have exactly one og:title tag');

        // Twitter Card
        $this->assertStringContainsString('<meta name="twitter:card" content="summary_large_image">', $html);
        $this->assertStringContainsString('<meta name="twitter:title" content="', $html);
        $this->assertStringContainsString('<meta name="twitter:description" content="', $html);

        // Organization JSON-LD
        $this->assertStringContainsString('"@context":"https://schema.org"', $html);
        $this->assertStringContainsString('"@type":"Organization"', $html);
        $this->assertStringContainsString('"name":"E7lal.com"', $html);
        $this->assertStringContainsString('"url":"https://www.e7lal.com"', $html);
        $this->assertStringContainsString('"logo":"https://www.e7lal.com/imgs/logo.png"', $html);
        $this->assertStringContainsString('"telephone":"+20-122-043-7090"', $html);
        $this->assertStringContainsString('"contactType":"customer service"', $html);
        $this->assertStringContainsString('"areaServed":"EG"', $html);
        $this->assertStringContainsString('"openingHours":"Sa-Th 09:00-21:00"', $html);
    }

    public function test_cars_index_has_complete_seo_tags(): void
    {
        $response = $this->get('/cars');

        $response->assertStatus(200);
        $html = $response->getContent();

        // Meta description
        $this->assertStringContainsString('name="description"', $html);
        $this->assertStringContainsString('تصفح مجموعة واسعة من السيارات المستعملة', $html);
        $descriptionCount = substr_count($html, 'name="description"');
        $this->assertEquals(1, $descriptionCount, 'Should have exactly one meta description tag');

        // Canonical URL
        $this->assertStringContainsString('<link rel="canonical" href="https://www.e7lal.com/cars">', $html);
        $canonicalCount = substr_count($html, 'rel="canonical"');
        $this->assertEquals(1, $canonicalCount, 'Should have exactly one canonical tag');

        // Open Graph tags
        $this->assertStringContainsString('property="og:title"', $html);
        $this->assertStringContainsString('property="og:description"', $html);
        $this->assertStringContainsString('property="og:type" content="website"', $html);
        $this->assertStringContainsString('property="og:url" content="https://www.e7lal.com/cars"', $html);
        $this->assertStringContainsString('property="og:locale" content="ar_EG"', $html);
        $ogTitleCount = substr_count($html, 'property="og:title"');
        $this->assertEquals(1, $ogTitleCount, 'Should have exactly one og:title tag');

        // Twitter Card
        $this->assertStringContainsString('name="twitter:card"', $html);
    }

    public function test_blog_index_has_complete_seo_tags(): void
    {
        $response = $this->get('/blog');

        $response->assertStatus(200);
        $html = $response->getContent();

        // Meta description
        $this->assertStringContainsString('name="description"', $html);
        $this->assertStringContainsString('اقرأ أحدث المقالات والنصائح', $html);
        $descriptionCount = substr_count($html, 'name="description"');
        $this->assertEquals(1, $descriptionCount, 'Should have exactly one meta description tag');

        // Canonical URL
        $this->assertStringContainsString('<link rel="canonical" href="https://www.e7lal.com/blog">', $html);
        $canonicalCount = substr_count($html, 'rel="canonical"');
        $this->assertEquals(1, $canonicalCount, 'Should have exactly one canonical tag');

        // Open Graph tags
        $this->assertStringContainsString('property="og:title"', $html);
        $ogTitleCount = substr_count($html, 'property="og:title"');
        $this->assertEquals(1, $ogTitleCount, 'Should have exactly one og:title tag');
    }

    public function test_about_page_has_complete_seo_tags(): void
    {
        $response = $this->get('/about');

        $response->assertStatus(200);
        $html = $response->getContent();

        // Meta description
        $this->assertStringContainsString('name="description"', $html);
        $descriptionCount = substr_count($html, 'name="description"');
        $this->assertEquals(1, $descriptionCount, 'Should have exactly one meta description tag');

        // Canonical URL
        $this->assertStringContainsString('<link rel="canonical" href="https://www.e7lal.com/about">', $html);
        $canonicalCount = substr_count($html, 'rel="canonical"');
        $this->assertEquals(1, $canonicalCount, 'Should have exactly one canonical tag');

        // Open Graph tags
        $ogTitleCount = substr_count($html, 'property="og:title"');
        $this->assertEquals(1, $ogTitleCount, 'Should have exactly one og:title tag');
    }

    public function test_car_detail_page_has_complete_seo_tags(): void
    {
        $car = Car::create([
            'brand' => 'تويوتا',
            'model' => 'كورولا',
            'year' => 2020,
            'price' => 350000,
            'fuel_type' => 'petrol',
            'status' => 'available',
        ]);

        $response = $this->get(route('cars.show', $car));

        $response->assertStatus(200);
        $html = $response->getContent();

        // Meta description
        $this->assertStringContainsString('name="description"', $html);
        $this->assertStringContainsString('تويوتا كورولا', $html);
        $descriptionCount = substr_count($html, 'name="description"');
        $this->assertEquals(1, $descriptionCount, 'Should have exactly one meta description tag');

        // Fuel type should be in Arabic, not English
        $this->assertStringContainsString('بنزين', $html, 'Fuel type should be in Arabic (بنزين)');
        $this->assertStringNotContainsString('petrol', $html, 'Fuel type should not appear as raw English value');

        // Canonical URL
        $this->assertStringContainsString('rel="canonical"', $html);
        $canonicalCount = substr_count($html, 'rel="canonical"');
        $this->assertEquals(1, $canonicalCount, 'Should have exactly one canonical tag');

        // Open Graph tags
        $this->assertStringContainsString('property="og:title"', $html);
        $this->assertStringContainsString('property="og:type" content="product"', $html);
        $ogTitleCount = substr_count($html, 'property="og:title"');
        $this->assertEquals(1, $ogTitleCount, 'Should have exactly one og:title tag');
    }

    public function test_car_with_diesel_shows_arabic_fuel_type(): void
    {
        $car = Car::create([
            'brand' => 'مرسيدس',
            'model' => 'C-Class',
            'year' => 2019,
            'price' => 500000,
            'fuel_type' => 'diesel',
            'status' => 'available',
        ]);

        $response = $this->get(route('cars.show', $car));
        $html = $response->getContent();

        // Should show Arabic diesel, not English
        $this->assertStringContainsString('ديزل', $html, 'Diesel should appear in Arabic');
        $this->assertStringNotContainsString('diesel', $html, 'Should not show raw English diesel value');
    }

    public function test_car_with_unknown_fuel_type_omits_fuel_from_description(): void
    {
        $car = Car::create([
            'brand' => 'هيونداي',
            'model' => 'Elantra',
            'year' => 2021,
            'price' => 400000,
            'fuel_type' => 'unknown_fuel',
            'status' => 'available',
        ]);

        $response = $this->get(route('cars.show', $car));
        $html = $response->getContent();

        // Should not contain "نوع الوقود" in meta description when fuel type is unknown
        // Extract meta description
        preg_match('/<meta name="description" content="([^"]*)"/', $html, $matches);
        $description = $matches[1] ?? '';

        $this->assertStringNotContainsString('نوع الوقود unknown_fuel', $description, 'Should not show raw unknown fuel type');
        $this->assertStringNotContainsString('unknown_fuel', $description, 'Should not contain unknown fuel value in description');
    }

    public function test_blog_post_has_complete_seo_tags(): void
    {
        $post = BlogPost::create([
            'title' => 'دليل شراء السيارات المستعملة',
            'slug' => 'guide-buying-used-cars',
            'body' => 'محتوى المقال هنا',
            'excerpt' => 'هذا دليل شامل لشراء السيارات المستعملة',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $response = $this->get(route('blog.show', $post->slug));

        $response->assertStatus(200);
        $html = $response->getContent();

        // Meta description
        $this->assertStringContainsString('name="description"', $html);
        $descriptionCount = substr_count($html, 'name="description"');
        $this->assertEquals(1, $descriptionCount, 'Should have exactly one meta description tag');

        // Canonical URL
        $this->assertStringContainsString('rel="canonical"', $html);
        $canonicalCount = substr_count($html, 'rel="canonical"');
        $this->assertEquals(1, $canonicalCount, 'Should have exactly one canonical tag');

        // Open Graph tags
        $this->assertStringContainsString('property="og:title"', $html);
        $this->assertStringContainsString('property="og:type" content="article"', $html);
        $this->assertStringContainsString('property="og:locale" content="ar_EG"', $html);
        $ogTitleCount = substr_count($html, 'property="og:title"');
        $this->assertEquals(1, $ogTitleCount, 'Should have exactly one og:title tag');

        // Twitter Card
        $this->assertStringContainsString('name="twitter:card"', $html);
    }

    public function test_homepage_organization_json_ld_is_valid_json(): void
    {
        $response = $this->get('/');
        $html = $response->getContent();

        // Extract JSON-LD
        preg_match('/<script type="application\/ld\+json">\s*({.*?})\s*<\/script>/s', $html, $matches);
        
        $this->assertNotEmpty($matches, 'Should have Organization JSON-LD');
        
        $jsonLd = $matches[1];
        $decoded = json_decode($jsonLd, true);
        
        $this->assertNotNull($decoded, 'JSON-LD should be valid JSON');
        $this->assertEquals('https://schema.org', $decoded['@context']);
        $this->assertEquals('Organization', $decoded['@type']);
        $this->assertEquals('E7lal.com', $decoded['name']);
        $this->assertEquals('https://www.e7lal.com', $decoded['url']);
    }
}
