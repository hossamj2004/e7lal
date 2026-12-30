<?php

namespace Tests\Feature;

use App\Models\Car;
use App\Models\ExchangeRequest;
use App\Models\SwapLead;
use App\Models\SwapLeadFollowUp;
use App\Models\SwapLeadHistory;
use App\Models\SwapLeadMessage;
use App\Support\EgyptianPhone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SwapCrmTest extends TestCase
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

    public function test_secret_crm_index_is_accessible_without_login(): void
    {
        $response = $this->get($this->crmUrl());

        $response->assertOk();
        $response->assertSee('CRM البدل', false);
        $response->assertSee('noindex, nofollow', false);
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_guessable_crm_paths_return_404(): void
    {
        $this->get('/crm')->assertNotFound();
        $this->get('/admin/crm')->assertNotFound();
        $this->get('/swap-crm')->assertNotFound();
        $this->get('/admin/swap-crm')->assertNotFound();
    }

    public function test_lead_can_be_created_with_full_swap_details(): void
    {
        $car = Car::factory()->create();

        $response = $this->post($this->crmUrl('/leads'), [
            'client_name' => 'أحمد محمد',
            'phone' => '01012345678',
            'source' => 'whatsapp',
            'source_url' => 'https://facebook.com/ads/123',
            'car_title' => 'هيونداي إلنترا 2019',
            'car_specs' => 'فابريكا برا',
            'asking_price' => 450000,
            'swap_type' => 'my_stock',
            'target_car_id' => $car->id,
            'wanted_car' => null,
            'meeting_location' => 'مدينة نصر',
            'notes' => 'عميل جاد',
        ]);

        $lead = SwapLead::first();
        $this->assertNotNull($lead);
        $response->assertRedirect(route('swap-crm.show', $lead));

        $this->assertDatabaseHas('swap_leads', [
            'client_name' => 'أحمد محمد',
            'phone' => '01012345678',
            'phone_normalized' => '201012345678',
            'stage' => 'new',
            'target_car_id' => $car->id,
            'source' => 'whatsapp',
        ]);

        $this->assertDatabaseHas('swap_lead_history', [
            'swap_lead_id' => $lead->id,
            'to_stage' => 'new',
        ]);
    }

    public function test_duplicate_phone_is_rejected_even_with_different_format(): void
    {
        SwapLead::factory()->create([
            'phone' => '01099998888',
        ]);

        $response = $this->from($this->crmUrl())->post($this->crmUrl('/leads'), [
            'client_name' => 'عميل تاني',
            'phone' => '+20 109 999 8888',
            'source' => 'manual',
            'car_title' => 'كيا سيراتو',
            'swap_type' => 'custom_request',
            'wanted_car' => 'تويوتا كورولا',
        ]);

        $response->assertSessionHasErrors('phone');
        $this->assertSame(1, SwapLead::count());
    }

    public function test_stage_transition_logs_history_and_updates_stage_entered_at(): void
    {
        $lead = SwapLead::factory()->create([
            'stage' => SwapLead::STAGE_NEW,
            'stage_entered_at' => now()->subDay(),
        ]);

        $oldEntered = $lead->stage_entered_at->copy();

        $response = $this->post($this->crmUrl("/leads/{$lead->id}/stage"), [
            'stage' => SwapLead::STAGE_CONTACTED,
            'note' => 'كلمت العميل واتساب',
        ]);

        $response->assertRedirect();
        $lead->refresh();

        $this->assertSame(SwapLead::STAGE_CONTACTED, $lead->stage);
        $this->assertTrue($lead->stage_entered_at->greaterThan($oldEntered));

        $this->assertDatabaseHas('swap_lead_history', [
            'swap_lead_id' => $lead->id,
            'from_stage' => SwapLead::STAGE_NEW,
            'to_stage' => SwapLead::STAGE_CONTACTED,
            'note' => 'كلمت العميل واتساب',
        ]);
    }

    public function test_new_to_contacted_increments_daily_outreach_counter(): void
    {
        $lead = SwapLead::factory()->create(['stage' => SwapLead::STAGE_NEW]);

        $this->assertSame(0, SwapLead::todaysOutreachCount());

        $this->post($this->crmUrl("/leads/{$lead->id}/stage"), [
            'stage' => SwapLead::STAGE_CONTACTED,
        ])->assertRedirect();

        $this->assertSame(1, SwapLead::todaysOutreachCount());

        $index = $this->get($this->crmUrl());
        $index->assertOk();
        $index->assertSee('تواصل اليوم', false);
        $index->assertSee('id="outreachTodayNum"', false);
    }

    public function test_can_add_individual_chat_messages(): void
    {
        $lead = SwapLead::factory()->create();

        $this->post($this->crmUrl("/leads/{$lead->id}/messages"), [
            'direction' => 'incoming',
            'body' => 'السلام عليكم hum عايز أبدل',
        ])->assertRedirect();

        $this->post($this->crmUrl("/leads/{$lead->id}/messages"), [
            'direction' => 'outgoing',
            'body' => 'أهلاً، ممكن صور العربية؟',
        ])->assertRedirect();

        $this->assertSame(2, $lead->messages()->count());
        $this->assertDatabaseHas('swap_lead_messages', [
            'swap_lead_id' => $lead->id,
            'direction' => 'incoming',
            'body' => 'السلام عليكم hum عايز أبدل',
        ]);
    }

    public function test_lead_show_renders_whatsapp_style_chat_with_cairo_times(): void
    {
        $lead = SwapLead::factory()->create(['client_name' => 'Karim Moghazy Kimo']);

        SwapLeadMessage::query()->create([
            'swap_lead_id' => $lead->id,
            'direction' => 'inbound',
            'body' => "مطلوب معاك ايه\nhttps://www.e7lal.com/cars/very-long-url-path-that-must-wrap",
            'sender_label' => 'Karim Moghazy Kimo',
            'sent_at' => '2026-12-26 12:23:00',
            'from_paste' => true,
        ]);

        SwapLeadMessage::query()->create([
            'swap_lead_id' => $lead->id,
            'direction' => 'outbound',
            'body' => "معايا تويوتا ياريس 2007\nأوتوماتيك",
            'sender_label' => 'Grok Bot',
            'sent_at' => '2026-12-27 07:23:00',
            'from_paste' => true,
        ]);

        $inbound = $lead->messages()->where('direction', 'inbound')->first();
        $this->assertSame('incoming', $inbound->normalized_direction);
        $this->assertSame('العميل', $inbound->direction_label);
        $this->assertSame(
            $inbound->sent_at->copy()->timezone('Africa/Cairo')->format('d/m H:i'),
            $inbound->formatted_sent_at
        );

        $response = $this->get($this->crmUrl("/leads/{$lead->id}"));
        $response->assertOk();
        $response->assertDontSee('>inbound<', false);
        $response->assertDontSee('>outbound<', false);
        $response->assertSee('chat-bubble--incoming', false);
        $response->assertSee('chat-bubble--outgoing', false);
        $response->assertSee('العميل', false);
        $response->assertSee('إحنا', false);
        $response->assertSee($inbound->formatted_sent_at, false);
        $response->assertSee('chat-body', false);
        $response->assertSee('overflow-wrap: anywhere', false);
    }

    public function test_can_paste_whatsapp_transcript(): void
    {
        $lead = SwapLead::factory()->create(['client_name' => 'أحمد']);

        $transcript = <<<'TXT'
24/12/2024, 10:30 - أحمد: السلام عليكم
24/12/2024, 10:31 - Hossam: أهلاً أحمد
24/12/2024, 10:32 - أحمد: عايز أبدل عربيتي
TXT;

        $response = $this->post($this->crmUrl("/leads/{$lead->id}/chat-paste"), [
            'transcript' => $transcript,
        ]);

        $response->assertRedirect();
        $this->assertSame(3, $lead->messages()->count());
        $this->assertTrue($lead->messages()->where('from_paste', true)->exists());
        $this->assertTrue($lead->messages()->where('direction', 'outgoing')->exists());
        $this->assertTrue($lead->messages()->where('direction', 'incoming')->exists());
    }

    public function test_follow_ups_can_be_created_and_completed(): void
    {
        $lead = SwapLead::factory()->create();

        $this->post($this->crmUrl("/leads/{$lead->id}/follow-ups"), [
            'due_at' => now()->subHour()->format('Y-m-d H:i:s'),
            'note' => 'كلمه تاني',
        ])->assertRedirect();

        $followUp = SwapLeadFollowUp::first();
        $this->assertNotNull($followUp);
        $this->assertTrue($followUp->isOverdue());

        $show = $this->get($this->crmUrl("/leads/{$lead->id}"));
        $show->assertOk();
        $show->assertSee('متأخر', false);
        $show->assertSee('كلمه تاني', false);

        $this->post($this->crmUrl("/follow-ups/{$followUp->id}/complete"))->assertRedirect();
        $this->assertNotNull($followUp->fresh()->completed_at);
    }

    public function test_exchange_request_can_be_imported_without_phone_duplicate(): void
    {
        $request = ExchangeRequest::factory()->create([
            'phone' => '01112223344',
            'car_model' => 'نيسان صني 2016',
            'ad_link' => 'https://example.com/ad/99',
        ]);

        $response = $this->post($this->crmUrl("/import/exchange-requests/{$request->id}"));
        $lead = SwapLead::first();

        $this->assertNotNull($lead);
        $response->assertRedirect(route('swap-crm.show', $lead));
        $this->assertSame($request->id, $lead->exchange_request_id);
        $this->assertSame('e7lal.com', $lead->source);
        $this->assertSame('نيسان صني 2016', $lead->car_title);

        // Second import with same phone must fail gracefully
        $dup = ExchangeRequest::factory()->create([
            'phone' => '01112223344',
            'car_model' => 'عربية تانية',
        ]);

        $again = $this->post($this->crmUrl("/import/exchange-requests/{$dup->id}"));
        $again->assertRedirect(route('swap-crm.show', $lead));
        $this->assertSame(1, SwapLead::count());
    }

    public function test_search_filters_leads_by_phone_name_or_car(): void
    {
        SwapLead::factory()->create([
            'client_name' => 'سارة علي',
            'phone' => '01055556666',
            'car_title' => 'تويوتا كورولا 2018',
        ]);
        SwapLead::factory()->create([
            'client_name' => 'محمود',
            'phone' => '01077778888',
            'car_title' => 'كيا سبورتاج',
        ]);

        $byName = $this->get($this->crmUrl() . '?q=' . urlencode('سارة'));
        $byName->assertOk();
        $byName->assertSee('سارة علي', false);
        $byName->assertDontSee('محمود', false);

        $byCar = $this->get($this->crmUrl() . '?q=' . urlencode('سبورتاج'));
        $byCar->assertOk();
        $byCar->assertSee('محمود', false);

        $byPhone = $this->get($this->crmUrl() . '?q=01055556666');
        $byPhone->assertOk();
        $byPhone->assertSee('سارة علي', false);
    }

    public function test_stage_tabs_show_live_counts(): void
    {
        SwapLead::factory()->count(2)->create(['stage' => SwapLead::STAGE_NEW]);
        SwapLead::factory()->create(['stage' => SwapLead::STAGE_OFFER]);

        $response = $this->get($this->crmUrl());
        $response->assertOk();
        $response->assertSee('جديد', false);
        $response->assertSee('عرض', false);
    }

    public function test_whatsapp_and_tel_links_use_normalized_egyptian_numbers(): void
    {
        $lead = SwapLead::factory()->create(['phone' => '01012345678']);

        $this->assertSame('https://wa.me/201012345678', $lead->whatsapp_url);
        $this->assertSame('tel:01012345678', $lead->tel_url);

        $show = $this->get($this->crmUrl("/leads/{$lead->id}"));
        $show->assertOk();
        $show->assertSee('https://wa.me/201012345678', false);
        $show->assertSee('tel:01012345678', false);
        $show->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_egyptian_phone_helper_normalizes_common_formats(): void
    {
        $this->assertSame('201012345678', EgyptianPhone::normalize('01012345678'));
        $this->assertSame('201012345678', EgyptianPhone::normalize('+20 101 234 5678'));
        $this->assertSame('201012345678', EgyptianPhone::normalize('00201012345678'));
        $this->assertSame('01012345678', EgyptianPhone::display('201012345678'));
    }

    public function test_closed_lost_stores_reason(): void
    {
        $lead = SwapLead::factory()->create(['stage' => SwapLead::STAGE_OFFER]);

        $this->post($this->crmUrl("/leads/{$lead->id}/stage"), [
            'stage' => SwapLead::STAGE_CLOSED_LOST,
            'note' => 'مش مناسب',
            'closed_reason' => 'السعر عالي',
        ])->assertRedirect();

        $lead->refresh();
        $this->assertSame(SwapLead::STAGE_CLOSED_LOST, $lead->stage);
        $this->assertSame('السعر عالي', $lead->closed_reason);
    }

    public function test_crm_is_not_linked_from_public_home_or_sitemap(): void
    {
        $home = $this->get('/');
        $home->assertOk();
        $home->assertDontSee($this->secret, false);

        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertOk();
        $sitemap->assertDontSee($this->secret, false);
    }
}
