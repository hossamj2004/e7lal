<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactMessageTest extends TestCase
{
    use RefreshDatabase;

    protected string $secret;

    protected function setUp(): void
    {
        parent::setUp();
        $this->secret = trim((string) config('swap_crm.secret_path'), '/');
    }

    protected function crmUrl(string $path = ''): string
    {
        return '/' . $this->secret . ($path ? '/' . ltrim($path, '/') : '');
    }

    public function test_contact_page_is_accessible(): void
    {
        $this->get('/contact')
            ->assertOk()
            ->assertSee('ابعتلنا رسالة', false);
    }

    public function test_valid_submission_is_saved_and_no_mail_is_sent(): void
    {
        Mail::fake();

        $payload = [
            'name' => 'حسام أحمد',
            'phone' => '01220437090',
            'email' => 'visitor@example.com',
            'subject' => 'استفسار عام',
            'message' => 'مرحبا، أريد الاستفسار عن خدمة التبديل.',
        ];

        $response = $this->from('/contact')->post('/contact', $payload);

        $response->assertRedirect('/contact');
        $response->assertSessionHas('success', 'تم إرسال رسالتك بنجاح! سنتواصل معك في أقرب وقت ممكن.');

        $this->assertDatabaseHas('contact_messages', [
            'name' => 'حسام أحمد',
            'phone' => '01220437090',
            'email' => 'visitor@example.com',
            'subject' => 'استفسار عام',
            'message' => 'مرحبا، أريد الاستفسار عن خدمة التبديل.',
            'is_read' => false,
        ]);

        $this->assertSame(1, ContactMessage::count());
        Mail::assertNothingSent();
        Mail::assertNothingQueued();
    }

    public function test_invalid_submission_is_rejected_and_not_saved(): void
    {
        Mail::fake();

        $response = $this->from('/contact')->post('/contact', [
            'name' => '',
            'phone' => '',
            'email' => 'not-an-email',
            'subject' => '',
            'message' => '',
        ]);

        $response->assertRedirect('/contact');
        $response->assertSessionHasErrors(['name', 'phone', 'email', 'subject', 'message']);
        $this->assertDatabaseCount('contact_messages', 0);
        Mail::assertNothingSent();
    }

    public function test_contact_messages_list_is_on_secret_crm_path(): void
    {
        $older = ContactMessage::factory()->create([
            'name' => 'رسالة قديمة',
            'created_at' => now()->subDay(),
        ]);
        $newer = ContactMessage::factory()->create([
            'name' => 'رسالة جديدة',
            'created_at' => now(),
        ]);

        $response = $this->get($this->crmUrl('/contact-messages'));

        $response->assertOk();
        $response->assertSee('رسائل نموذج التواصل', false);
        $response->assertSee('رسالة جديدة', false);
        $response->assertSee('رسالة قديمة', false);
        $response->assertSee('noindex, nofollow', false);
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        // Newest first: newer name appears before older name in HTML
        $html = $response->getContent();
        $this->assertLessThan(
            strpos($html, 'رسالة قديمة'),
            strpos($html, 'رسالة جديدة')
        );

        $this->assertNotNull($older);
        $this->assertNotNull($newer);
    }

    public function test_guessable_contact_messages_paths_return_404(): void
    {
        $this->get('/contact-messages')->assertNotFound();
        $this->get('/admin/contact-messages')->assertNotFound();
        $this->get('/crm/contact-messages')->assertNotFound();
    }

    public function test_message_can_be_marked_as_read(): void
    {
        $message = ContactMessage::factory()->create(['is_read' => false]);

        $response = $this->from($this->crmUrl('/contact-messages'))
            ->post($this->crmUrl('/contact-messages/' . $message->id . '/read'));

        $response->assertRedirect($this->crmUrl('/contact-messages'));
        $this->assertTrue($message->fresh()->is_read);
    }

    public function test_success_flash_is_rendered_on_contact_page(): void
    {
        $response = $this->withSession([
            'success' => 'تم إرسال رسالتك بنجاح! سنتواصل معك في أقرب وقت ممكن.',
        ])->get('/contact');

        $response->assertOk();
        $response->assertSee('تم إرسال رسالتك بنجاح!', false);
    }
}
