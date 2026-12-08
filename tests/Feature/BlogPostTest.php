<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogPostTest extends TestCase
{
    use RefreshDatabase;

    public function test_markdown_links_are_rendered_as_clickable_links(): void
    {
        $post = BlogPost::create([
            'title' => 'Test Post',
            'slug' => 'test-post',
            'body' => 'Check out [this link](https://example.com) for more info.',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $response = $this->get(route('blog.show', $post->slug));

        $response->assertStatus(200);
        $response->assertSee('<a href="https://example.com">this link</a>', false);
    }

    public function test_bare_urls_are_autolinked(): void
    {
        $post = BlogPost::create([
            'title' => 'Test Post',
            'slug' => 'test-post-urls',
            'body' => 'Visit https://www.e7lal.com for more details.',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $response = $this->get(route('blog.show', $post->slug));

        $response->assertStatus(200);
        $response->assertSee('<a href="https://www.e7lal.com">https://www.e7lal.com</a>', false);
    }

    public function test_plain_text_with_paragraphs_is_preserved(): void
    {
        $post = BlogPost::create([
            'title' => 'Plain Text Post',
            'slug' => 'plain-text',
            'body' => "First paragraph.\n\nSecond paragraph.",
            'status' => 'published',
            'published_at' => now(),
        ]);

        $htmlBody = $post->html_body;

        $this->assertStringContainsString('<p>First paragraph.</p>', $htmlBody);
        $this->assertStringContainsString('<p>Second paragraph.</p>', $htmlBody);
    }

    public function test_single_newlines_become_line_breaks(): void
    {
        $post = BlogPost::create([
            'title' => 'Single Newline Test',
            'slug' => 'single-newline',
            'body' => "Line 1\nLine 2\nLine 3",
            'status' => 'published',
            'published_at' => now(),
        ]);

        $htmlBody = $post->html_body;

        // Single newlines should produce <br /> tags
        $this->assertStringContainsString('Line 1<br />', $htmlBody);
        $this->assertStringContainsString('Line 2<br />', $htmlBody);
        
        // Lines should not collapse together
        $this->assertStringNotContainsString('Line 1 Line 2', $htmlBody);
    }

    public function test_html_input_is_escaped(): void
    {
        $post = BlogPost::create([
            'title' => 'HTML Test',
            'slug' => 'html-test',
            'body' => '<script>alert("xss")</script>',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $htmlBody = $post->html_body;

        $this->assertStringNotContainsString('<script>', $htmlBody);
        $this->assertStringContainsString('&lt;script&gt;', $htmlBody);
    }

    public function test_blog_posting_structured_data_is_present(): void
    {
        $post = BlogPost::create([
            'title' => 'Structured Data Test',
            'slug' => 'structured-data-test',
            'body' => 'Test content',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $response = $this->get(route('blog.show', $post->slug));

        $response->assertStatus(200);
        $response->assertSee('"@type":"BlogPosting"', false);
        $response->assertSee('"headline":', false);
        $response->assertSee('"datePublished":', false);
        $response->assertSee('"dateModified":', false);
        $response->assertSee('"author":', false);
        $response->assertSee('"publisher":', false);
        $response->assertSee('"mainEntityOfPage":', false);
    }

    public function test_breadcrumb_structured_data_is_present(): void
    {
        $post = BlogPost::create([
            'title' => 'Breadcrumb Test',
            'slug' => 'breadcrumb-test',
            'body' => 'Test content',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $response = $this->get(route('blog.show', $post->slug));

        $response->assertStatus(200);
        $response->assertSee('"@type":"BreadcrumbList"', false);
        $response->assertSee('"itemListElement":', false);
        $response->assertSee('"position":1', false);
        $response->assertSee('"position":2', false);
        $response->assertSee('"position":3', false);
        $response->assertSee('الرئيسية', false);
        $response->assertSee('المدونة', false);
    }

    public function test_view_renders_without_blade_errors(): void
    {
        $post = BlogPost::create([
            'title' => 'View Compilation Test',
            'slug' => 'view-test',
            'body' => 'Check [this link](https://www.e7lal.com/cars) and visit https://www.e7lal.com',
            'cover_image' => 'https://example.com/image.jpg',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $response = $this->get(route('blog.show', $post->slug));

        $response->assertStatus(200);
        
        $html = $response->getContent();
        
        // Verify JSON-LD has literal @context (not Blade-compiled)
        $this->assertStringContainsString('"@context":"https://schema.org"', $html);
        $this->assertStringContainsString('"@type":"BlogPosting"', $html);
        $this->assertStringContainsString('"@type":"BreadcrumbList"', $html);
        
        // Verify Markdown link renders as <a href>
        $this->assertStringContainsString('<a href="https://www.e7lal.com/cars">this link</a>', $html);
        
        // Verify bare URL is autolinked
        $this->assertStringContainsString('<a href="https://www.e7lal.com">https://www.e7lal.com</a>', $html);
        
        // Verify cover image is in BlogPosting JSON-LD
        $this->assertStringContainsString('"image":"https://example.com/image.jpg"', $html);
    }

    public function test_single_newlines_render_as_line_breaks(): void
    {
        $post = BlogPost::create([
            'title' => 'Line Break Test',
            'slug' => 'line-break-test',
            'body' => "مثال من عندنا:\n• السطر الأول\n• السطر الثاني\n• السطر الثالث",
            'status' => 'published',
            'published_at' => now(),
        ]);

        $response = $this->get(route('blog.show', $post->slug));

        $response->assertStatus(200);
        
        $html = $response->getContent();
        
        // Verify single newlines become <br /> tags
        $this->assertStringContainsString('مثال من عندنا:<br />', $html);
        $this->assertStringContainsString('• السطر الأول<br />', $html);
        $this->assertStringContainsString('• السطر الثاني<br />', $html);
        
        // The lines should not run together without breaks
        $this->assertStringNotContainsString('مثال من عندنا: • السطر', $html);
    }
}
