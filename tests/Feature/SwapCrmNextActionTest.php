<?php

namespace Tests\Feature;

use App\Models\SwapLead;
use App\Models\SwapLeadHistory;
use App\Models\SwapLeadMessage;
use App\Support\SwapLeadActionResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SwapCrmNextActionTest extends TestCase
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

    public function test_my_car_accepted_is_urgent_call_client(): void
    {
        $lead = SwapLead::factory()->create([
            'stage' => SwapLead::STAGE_MY_CAR_ACCEPTED,
            'client_name' => 'محمود قبل العربي',
            'city' => 'العاشر من رمضان',
        ]);

        $resolved = app(SwapLeadActionResolver::class)->resolve($lead);

        $this->assertSame(SwapLeadActionResolver::ACTION_CALL_CLIENT, $resolved['action']);
        $this->assertSame(SwapLeadActionResolver::PRIORITY_URGENT, $resolved['priority']);
        $this->assertTrue($resolved['is_human']);
        $this->assertSame('اتصل بالعميل', $resolved['label']);
    }

    public function test_unreplied_incoming_message_over_threshold_is_urgent_call(): void
    {
        $lead = SwapLead::factory()->contacted()->create([
            'client_name' => 'سارة ردّت',
        ]);

        SwapLeadMessage::query()->create([
            'swap_lead_id' => $lead->id,
            'direction' => 'outgoing',
            'body' => 'ممكن صور؟',
            'sent_at' => now()->subHours(10),
            'from_paste' => false,
        ]);

        SwapLeadMessage::query()->create([
            'swap_lead_id' => $lead->id,
            'direction' => 'incoming',
            'body' => 'أبعتلك الصور دلوقتي',
            'sent_at' => now()->subHours(5),
            'from_paste' => false,
        ]);

        $resolved = app(SwapLeadActionResolver::class)->resolve($lead->fresh());

        $this->assertSame(SwapLeadActionResolver::ACTION_CALL_CLIENT, $resolved['action']);
        $this->assertSame(SwapLeadActionResolver::PRIORITY_URGENT, $resolved['priority']);
    }

    public function test_outbound_last_message_means_waiting_on_bot(): void
    {
        $lead = SwapLead::factory()->contacted()->create();

        SwapLeadMessage::query()->create([
            'swap_lead_id' => $lead->id,
            'direction' => 'outbound',
            'body' => 'هشوفلك عربيات',
            'sent_at' => now()->subHour(),
            'from_paste' => false,
        ]);

        $resolved = app(SwapLeadActionResolver::class)->resolve($lead->fresh());

        $this->assertSame(SwapLeadActionResolver::ACTION_WAITING_CLIENT, $resolved['action']);
        $this->assertSame(SwapLeadActionResolver::PRIORITY_NORMAL, $resolved['priority']);
        $this->assertFalse($resolved['is_human']);
    }

    public function test_meeting_at_tagamoa_derives_meet_action(): void
    {
        $lead = SwapLead::factory()->create([
            'stage' => SwapLead::STAGE_MY_CAR_ACCEPTED,
            'meeting_at' => now()->addHours(3),
            'meeting_location' => 'التجمع الأول',
        ]);

        $resolved = app(SwapLeadActionResolver::class)->resolve($lead);

        $this->assertSame(SwapLeadActionResolver::ACTION_MEET_AT_TAGAMOA, $resolved['action']);
        $this->assertSame(SwapLeadActionResolver::PRIORITY_URGENT, $resolved['priority']);
    }

    public function test_meeting_at_client_city_derives_inspect_their_car(): void
    {
        $lead = SwapLead::factory()->create([
            'stage' => SwapLead::STAGE_CONTACTED,
            'meeting_at' => now()->addDays(2),
            'meeting_location' => 'بلبيس عند البيت',
            'city' => 'بلبيس',
        ]);

        $resolved = app(SwapLeadActionResolver::class)->resolve($lead);

        $this->assertSame(SwapLeadActionResolver::ACTION_INSPECT_THEIR_CAR, $resolved['action']);
        $this->assertSame(SwapLeadActionResolver::PRIORITY_IMPORTANT, $resolved['priority']);
    }

    public function test_other_car_stage_needs_send_other_car(): void
    {
        $lead = SwapLead::factory()->create([
            'stage' => SwapLead::STAGE_OTHER_CAR,
            'wanted_car' => 'كورولا ٢٠١٨',
        ]);

        $resolved = app(SwapLeadActionResolver::class)->resolve($lead);

        $this->assertSame(SwapLeadActionResolver::ACTION_SEND_OTHER_CAR, $resolved['action']);
        $this->assertTrue($resolved['is_human']);
    }

    public function test_closed_lost_is_closed_normal(): void
    {
        $lead = SwapLead::factory()->closedLost()->create();

        $resolved = app(SwapLeadActionResolver::class)->resolve($lead);

        $this->assertSame(SwapLeadActionResolver::ACTION_CLOSED, $resolved['action']);
        $this->assertSame(SwapLeadActionResolver::PRIORITY_NORMAL, $resolved['priority']);
        $this->assertFalse($resolved['is_human']);
    }

    public function test_manual_override_beats_auto_derivation(): void
    {
        $lead = SwapLead::factory()->create([
            'stage' => SwapLead::STAGE_NEW,
            'next_action_override' => SwapLeadActionResolver::ACTION_CALL_CLIENT,
            'priority_override' => SwapLeadActionResolver::PRIORITY_URGENT,
        ]);

        $resolved = $lead->resolvedAction();

        $this->assertSame(SwapLeadActionResolver::ACTION_CALL_CLIENT, $resolved['action']);
        $this->assertSame(SwapLeadActionResolver::PRIORITY_URGENT, $resolved['priority']);
        $this->assertSame('manual', $resolved['source']);
    }

    public function test_index_shows_today_actions_section_with_arabic_labels(): void
    {
        SwapLead::factory()->create([
            'stage' => SwapLead::STAGE_MY_CAR_ACCEPTED,
            'client_name' => 'هشام العاجل',
            'car_title' => 'إلنترا ٢٠١٩',
            'city' => 'الشروق',
            'phone' => '01011112222',
        ]);

        SwapLead::factory()->create([
            'stage' => SwapLead::STAGE_NEW,
            'client_name' => 'عميل البوت',
            'phone' => '01033334444',
        ]);

        $response = $this->get($this->crmUrl());
        $response->assertOk();
        $response->assertSee('المطلوب منك النهارده', false);
        $response->assertSee('اتصل بالعميل', false);
        $response->assertSee('عاجل', false);
        $response->assertSee('هشام العاجل', false);
        $response->assertSee('مستني البوت / مقفول', false);
        $response->assertSee('مستني رد العميل (البوت متابع)', false);
        $response->assertSee('tel:01011112222', false);
    }

    public function test_complete_next_action_logs_history_and_sets_waiting(): void
    {
        $lead = SwapLead::factory()->create([
            'stage' => SwapLead::STAGE_MY_CAR_ACCEPTED,
            'client_name' => 'كمال',
        ]);

        $this->post($this->crmUrl("/leads/{$lead->id}/next-action/complete"), [
            'note' => 'كلّمته وحددنا معاد',
            'next_action' => SwapLeadActionResolver::ACTION_MEET_AT_TAGAMOA,
        ])->assertRedirect();

        $lead->refresh();
        $this->assertSame(SwapLeadActionResolver::ACTION_MEET_AT_TAGAMOA, $lead->next_action_override);
        $this->assertNotNull($lead->next_action_completed_at);

        $this->assertTrue(
            SwapLeadHistory::query()
                ->where('swap_lead_id', $lead->id)
                ->where('note', 'like', 'تم: اتصل بالعميل%')
                ->exists()
        );

        $show = $this->get($this->crmUrl("/leads/{$lead->id}"));
        $show->assertOk();
        $show->assertSee('روح المعاينة (التجمع الأول)', false);
        $show->assertSee('يدوي', false);
    }

    public function test_update_next_action_override_from_lead_page(): void
    {
        $lead = SwapLead::factory()->contacted()->create();

        $this->post($this->crmUrl("/leads/{$lead->id}/next-action"), [
            'next_action_override' => SwapLeadActionResolver::ACTION_SCHEDULE_INSPECTION,
            'priority_override' => SwapLeadActionResolver::PRIORITY_IMPORTANT,
            'next_action_due_at' => now()->addDay()->format('Y-m-d H:i:s'),
        ])->assertRedirect();

        $lead->refresh();
        $this->assertSame(SwapLeadActionResolver::ACTION_SCHEDULE_INSPECTION, $lead->next_action_override);
        $this->assertSame(SwapLeadActionResolver::PRIORITY_IMPORTANT, $lead->priority_override);
        $this->assertNotNull($lead->next_action_due_at);

        $show = $this->get($this->crmUrl("/leads/{$lead->id}"));
        $show->assertOk();
        $show->assertSee('حدد معاد معاينة', false);
        $show->assertSee('مهم', false);
    }

    public function test_clear_overrides_returns_to_auto(): void
    {
        $lead = SwapLead::factory()->create([
            'stage' => SwapLead::STAGE_NEW,
            'next_action_override' => SwapLeadActionResolver::ACTION_CALL_CLIENT,
            'priority_override' => SwapLeadActionResolver::PRIORITY_URGENT,
        ]);

        $this->post($this->crmUrl("/leads/{$lead->id}/next-action"), [
            'clear_overrides' => '1',
        ])->assertRedirect();

        $lead->refresh();
        $this->assertNull($lead->next_action_override);
        $this->assertNull($lead->priority_override);

        $resolved = $lead->resolvedAction();
        $this->assertSame(SwapLeadActionResolver::ACTION_WAITING_CLIENT, $resolved['action']);
        $this->assertSame('auto', $resolved['source']);
    }

    public function test_urgent_human_leads_sort_before_important_on_index(): void
    {
        $important = SwapLead::factory()->create([
            'stage' => SwapLead::STAGE_OTHER_CAR,
            'client_name' => 'مهم أولاً؟',
            'phone' => '01055550001',
            'stage_entered_at' => now()->subDays(2),
        ]);

        $urgent = SwapLead::factory()->create([
            'stage' => SwapLead::STAGE_MY_CAR_ACCEPTED,
            'client_name' => 'عاجل أولاً',
            'phone' => '01055550002',
            'stage_entered_at' => now()->subHour(),
        ]);

        $html = $this->get($this->crmUrl())->assertOk()->getContent();
        $posUrgent = strpos($html, 'عاجل أولاً');
        $posImportant = strpos($html, 'مهم أولاً؟');

        $this->assertNotFalse($posUrgent);
        $this->assertNotFalse($posImportant);
        $this->assertLessThan($posImportant, $posUrgent);

        $this->assertSame(SwapLeadActionResolver::PRIORITY_URGENT, $urgent->resolvedAction()['priority']);
        $this->assertSame(SwapLeadActionResolver::PRIORITY_IMPORTANT, $important->resolvedAction()['priority']);
    }

    public function test_done_button_default_sets_waiting_client(): void
    {
        $lead = SwapLead::factory()->create([
            'stage' => SwapLead::STAGE_OTHER_CAR,
        ]);

        $this->post($this->crmUrl("/leads/{$lead->id}/next-action/complete"))->assertRedirect();

        $lead->refresh();
        $this->assertSame(SwapLeadActionResolver::ACTION_WAITING_CLIENT, $lead->next_action_override);
        $this->assertSame(SwapLeadActionResolver::PRIORITY_NORMAL, $lead->priority_override);
    }
}
