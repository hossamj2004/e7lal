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

    protected function addMessage(SwapLead $lead, string $direction, string $body, $sentAt): void
    {
        SwapLeadMessage::query()->create([
            'swap_lead_id' => $lead->id,
            'direction' => $direction,
            'body' => $body,
            'sent_at' => $sentAt,
            'from_paste' => false,
            'sender_label' => $direction === 'incoming' || $direction === 'inbound'
                ? $lead->client_name
                : 'Grok Bot',
        ]);
    }

    public function test_fresh_my_car_accepted_within_48h_is_urgent(): void
    {
        $lead = SwapLead::factory()->create([
            'stage' => SwapLead::STAGE_MY_CAR_ACCEPTED,
            'client_name' => 'محمود قبل العربي',
            'city' => 'العاشر من رمضان',
            'stage_entered_at' => now()->subHours(12),
        ]);

        $resolved = app(SwapLeadActionResolver::class)->resolve($lead);

        $this->assertSame(SwapLeadActionResolver::ACTION_CALL_CLIENT, $resolved['action']);
        $this->assertSame(SwapLeadActionResolver::PRIORITY_URGENT, $resolved['priority']);
        $this->assertTrue($resolved['is_human']);
    }

    public function test_old_my_car_accepted_is_important_not_urgent(): void
    {
        $lead = SwapLead::factory()->create([
            'stage' => SwapLead::STAGE_MY_CAR_ACCEPTED,
            'stage_entered_at' => now()->subDays(5),
            'updated_at' => now()->subDays(5),
        ]);

        $resolved = app(SwapLeadActionResolver::class)->resolve($lead);

        $this->assertSame(SwapLeadActionResolver::ACTION_CALL_CLIENT, $resolved['action']);
        $this->assertSame(SwapLeadActionResolver::PRIORITY_IMPORTANT, $resolved['priority']);
    }

    public function test_stale_my_car_accepted_over_14_days_is_normal(): void
    {
        $lead = SwapLead::factory()->create([
            'stage' => SwapLead::STAGE_MY_CAR_ACCEPTED,
            'stage_entered_at' => now()->subDays(20),
            'updated_at' => now()->subDays(20),
        ]);

        $resolved = app(SwapLeadActionResolver::class)->resolve($lead);

        $this->assertSame(SwapLeadActionResolver::PRIORITY_NORMAL, $resolved['priority']);
        $this->assertTrue($resolved['is_human']);
    }

    public function test_unreplied_inbound_between_4_and_48_hours_is_urgent(): void
    {
        $lead = SwapLead::factory()->contacted()->create([
            'client_name' => 'سارة ردّت',
            'stage_entered_at' => now()->subDays(3),
        ]);

        $this->addMessage($lead, 'outgoing', 'ممكن صور؟', now()->subHours(20));
        $this->addMessage($lead, 'incoming', 'أبعتلك الصور دلوقتي', now()->subHours(6));

        $resolved = app(SwapLeadActionResolver::class)->resolve($lead->fresh());

        $this->assertSame(SwapLeadActionResolver::ACTION_CALL_CLIENT, $resolved['action']);
        $this->assertSame(SwapLeadActionResolver::PRIORITY_URGENT, $resolved['priority']);
    }

    public function test_unreplied_inbound_under_4_hours_is_important_not_urgent(): void
    {
        $lead = SwapLead::factory()->contacted()->create([
            'stage_entered_at' => now()->subDay(),
        ]);

        $this->addMessage($lead, 'incoming', 'ممكن نكلم؟', now()->subHours(2));

        $resolved = app(SwapLeadActionResolver::class)->resolve($lead->fresh());

        $this->assertSame(SwapLeadActionResolver::ACTION_CALL_CLIENT, $resolved['action']);
        $this->assertSame(SwapLeadActionResolver::PRIORITY_IMPORTANT, $resolved['priority']);
    }

    public function test_unreplied_inbound_days_old_is_important_not_urgent(): void
    {
        $lead = SwapLead::factory()->contacted()->create([
            'stage_entered_at' => now()->subDays(4),
        ]);

        $this->addMessage($lead, 'incoming', 'رد عليا لو سمحت', now()->subDays(3));

        $resolved = app(SwapLeadActionResolver::class)->resolve($lead->fresh());

        $this->assertSame(SwapLeadActionResolver::ACTION_CALL_CLIENT, $resolved['action']);
        $this->assertSame(SwapLeadActionResolver::PRIORITY_IMPORTANT, $resolved['priority']);
    }

    public function test_unreplied_inbound_over_14_days_is_normal_overdue(): void
    {
        $lead = SwapLead::factory()->contacted()->create([
            'stage_entered_at' => now()->subDays(30),
            'updated_at' => now()->subDays(30),
        ]);

        $this->addMessage($lead, 'incoming', 'فين الرد؟', now()->subDays(21));

        $resolved = app(SwapLeadActionResolver::class)->resolve($lead->fresh());

        $this->assertSame(SwapLeadActionResolver::PRIORITY_NORMAL, $resolved['priority']);
    }

    public function test_outbound_last_message_means_waiting_on_bot(): void
    {
        $lead = SwapLead::factory()->contacted()->create();

        $this->addMessage($lead, 'outbound', 'هشوفلك عربيات', now()->subHour());

        $resolved = app(SwapLeadActionResolver::class)->resolve($lead->fresh());

        $this->assertSame(SwapLeadActionResolver::ACTION_WAITING_CLIENT, $resolved['action']);
        $this->assertSame(SwapLeadActionResolver::PRIORITY_NORMAL, $resolved['priority']);
        $this->assertFalse($resolved['is_human']);
    }

    public function test_meeting_today_at_tagamoa_is_urgent(): void
    {
        $lead = SwapLead::factory()->create([
            'stage' => SwapLead::STAGE_MY_CAR_ACCEPTED,
            'meeting_at' => now('Africa/Cairo')->setTime(17, 0),
            'meeting_location' => 'التجمع الأول',
            'stage_entered_at' => now()->subDays(2),
        ]);

        $resolved = app(SwapLeadActionResolver::class)->resolve($lead);

        $this->assertSame(SwapLeadActionResolver::ACTION_MEET_AT_TAGAMOA, $resolved['action']);
        $this->assertSame(SwapLeadActionResolver::PRIORITY_URGENT, $resolved['priority']);
    }

    public function test_meeting_at_client_city_tomorrow_is_important(): void
    {
        $lead = SwapLead::factory()->create([
            'stage' => SwapLead::STAGE_CONTACTED,
            'meeting_at' => now()->addDays(2),
            'meeting_location' => 'بلبيس عند البيت',
            'city' => 'بلبيس',
            'stage_entered_at' => now()->subDays(3),
        ]);

        $resolved = app(SwapLeadActionResolver::class)->resolve($lead);

        $this->assertSame(SwapLeadActionResolver::ACTION_INSPECT_THEIR_CAR, $resolved['action']);
        $this->assertSame(SwapLeadActionResolver::PRIORITY_IMPORTANT, $resolved['priority']);
    }

    public function test_other_car_stage_needs_send_other_car_important_when_fresh(): void
    {
        $lead = SwapLead::factory()->create([
            'stage' => SwapLead::STAGE_OTHER_CAR,
            'wanted_car' => 'كورولا ٢٠١٨',
            'stage_entered_at' => now()->subDays(2),
        ]);

        $resolved = app(SwapLeadActionResolver::class)->resolve($lead);

        $this->assertSame(SwapLeadActionResolver::ACTION_SEND_OTHER_CAR, $resolved['action']);
        $this->assertSame(SwapLeadActionResolver::PRIORITY_IMPORTANT, $resolved['priority']);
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

    public function test_today_board_spans_all_pages_not_just_current_pagination(): void
    {
        // Page size is 24. Put 30 actionable leads; only ~6 would fit with waiting filler
        // if the board wrongly used the first page alone.
        for ($i = 0; $i < 30; $i++) {
            SwapLead::factory()->create([
                'stage' => SwapLead::STAGE_MY_CAR_ACCEPTED,
                'client_name' => "عميل عاجل {$i}",
                'phone' => sprintf('0101%07d', $i),
                'stage_entered_at' => now()->subHours(6 + $i),
                'updated_at' => now()->subHours(6 + $i),
            ]);
        }

        // Extra waiting leads so pagination has multiple pages.
        for ($i = 0; $i < 20; $i++) {
            $lead = SwapLead::factory()->create([
                'stage' => SwapLead::STAGE_CONTACTED,
                'client_name' => "مستني بوت {$i}",
                'phone' => sprintf('0102%07d', $i),
            ]);
            $this->addMessage($lead, 'outgoing', 'هنرد عليك', now()->subHour());
        }

        $this->assertSame(50, SwapLead::count());
        $this->assertGreaterThan(24, SwapLead::count());

        $response = $this->get($this->crmUrl());
        $response->assertOk();
        $response->assertSee('المطلوب منك النهارده', false);
        $response->assertSee('من كل الليدات المفتوحة', false);

        // Fresh accepts within 48h → urgent group count should be 30, not capped by page 24.
        $response->assertSee('>عاجل</h3>', false);
        $response->assertSee('>30</span>', false);

        // A lead that would be on page 2 of the flat list still appears in the today board.
        $response->assertSee('عميل عاجل 29', false);
    }

    public function test_today_board_ignores_stage_filter_of_list_below(): void
    {
        SwapLead::factory()->create([
            'stage' => SwapLead::STAGE_MY_CAR_ACCEPTED,
            'client_name' => 'ظاهر في المطلوب',
            'phone' => '01033330001',
            'stage_entered_at' => now()->subHours(8),
        ]);

        SwapLead::factory()->create([
            'stage' => SwapLead::STAGE_OFFER,
            'client_name' => 'عرض في القائمة',
            'phone' => '01033330002',
            'stage_entered_at' => now()->subDays(2),
        ]);

        $filtered = $this->get($this->crmUrl() . '?stage=offer');
        $filtered->assertOk();
        // Today board still shows the accepted-car urgent lead.
        $filtered->assertSee('ظاهر في المطلوب', false);
        $filtered->assertSee('المطلوب منك النهارده', false);
        // Filtered list below focuses on offer.
        $filtered->assertSee('عرض في القائمة', false);
    }

    public function test_index_groups_urgent_important_and_overdue(): void
    {
        SwapLead::factory()->create([
            'stage' => SwapLead::STAGE_MY_CAR_ACCEPTED,
            'client_name' => 'عاجل فريش',
            'phone' => '01044440001',
            'stage_entered_at' => now()->subHours(10),
        ]);

        SwapLead::factory()->create([
            'stage' => SwapLead::STAGE_OTHER_CAR,
            'client_name' => 'مهم متوسط',
            'phone' => '01044440002',
            'stage_entered_at' => now()->subDays(4),
            'updated_at' => now()->subDays(4),
        ]);

        SwapLead::factory()->create([
            'stage' => SwapLead::STAGE_MY_CAR_ACCEPTED,
            'client_name' => 'متأخر قديم',
            'phone' => '01044440003',
            'stage_entered_at' => now()->subDays(25),
            'updated_at' => now()->subDays(25),
        ]);

        $response = $this->get($this->crmUrl());
        $response->assertOk();
        $response->assertSee('عاجل فريش', false);
        $response->assertSee('مهم متوسط', false);
        $response->assertSee('متأخرين / محتاجين متابعة', false);
        $response->assertSee('متأخر قديم', false);

        $html = $response->getContent();
        $this->assertLessThan(
            strpos($html, 'مهم متوسط'),
            strpos($html, 'عاجل فريش')
        );
    }

    public function test_complete_next_action_logs_history_and_sets_waiting(): void
    {
        $lead = SwapLead::factory()->create([
            'stage' => SwapLead::STAGE_MY_CAR_ACCEPTED,
            'client_name' => 'كمال',
            'stage_entered_at' => now()->subHours(5),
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

    public function test_done_button_default_sets_waiting_client(): void
    {
        $lead = SwapLead::factory()->create([
            'stage' => SwapLead::STAGE_OTHER_CAR,
            'stage_entered_at' => now()->subDay(),
        ]);

        $this->post($this->crmUrl("/leads/{$lead->id}/next-action/complete"))->assertRedirect();

        $lead->refresh();
        $this->assertSame(SwapLeadActionResolver::ACTION_WAITING_CLIENT, $lead->next_action_override);
        $this->assertSame(SwapLeadActionResolver::PRIORITY_NORMAL, $lead->priority_override);
    }

    public function test_build_today_board_counts_match_realistic_mix(): void
    {
        // 5 urgent: fresh accepts
        for ($i = 0; $i < 5; $i++) {
            SwapLead::factory()->create([
                'stage' => SwapLead::STAGE_MY_CAR_ACCEPTED,
                'phone' => sprintf('0110%07d', $i),
                'stage_entered_at' => now()->subHours(8 + $i),
                'updated_at' => now()->subHours(8 + $i),
            ]);
        }

        // 3 urgent: unreplied inbound 4–48h
        for ($i = 0; $i < 3; $i++) {
            $lead = SwapLead::factory()->contacted()->create([
                'phone' => sprintf('0111%07d', $i),
                'stage_entered_at' => now()->subDays(2),
            ]);
            $this->addMessage($lead, 'incoming', 'محتاج رد', now()->subHours(10 + $i));
        }

        // 22 important: old unreplied / other_car within 14d
        for ($i = 0; $i < 14; $i++) {
            $lead = SwapLead::factory()->contacted()->create([
                'phone' => sprintf('0112%07d', $i),
                'stage_entered_at' => now()->subDays(5),
            ]);
            $this->addMessage($lead, 'incoming', 'رسالة قديمة', now()->subDays(4));
        }
        for ($i = 0; $i < 8; $i++) {
            SwapLead::factory()->create([
                'stage' => SwapLead::STAGE_OTHER_CAR,
                'phone' => sprintf('0113%07d', $i),
                'stage_entered_at' => now()->subDays(3 + ($i % 5)),
            ]);
        }

        // 20 overdue/normal human (>14d)
        for ($i = 0; $i < 20; $i++) {
            SwapLead::factory()->create([
                'stage' => SwapLead::STAGE_MY_CAR_ACCEPTED,
                'phone' => sprintf('0114%07d', $i),
                'stage_entered_at' => now()->subDays(16 + $i),
            ]);
        }

        // 21 waiting / closed → 71 total, ~50 actionable
        for ($i = 0; $i < 14; $i++) {
            $lead = SwapLead::factory()->create([
                'stage' => SwapLead::STAGE_NEW,
                'phone' => sprintf('0115%07d', $i),
            ]);
            $this->addMessage($lead, 'outgoing', 'البوت بيرد', now()->subHours(2));
        }
        for ($i = 0; $i < 7; $i++) {
            SwapLead::factory()->closedLost()->create([
                'phone' => sprintf('0116%07d', $i),
            ]);
        }

        // 5+3+14+8+20+14+7 = 71; actionable human = 5+3+14+8+20 = 50
        $this->assertSame(71, SwapLead::count());

        $board = app(SwapLeadActionResolver::class)->buildTodayBoard();

        $this->assertSame(8, $board['counts']['urgent']);
        $this->assertSame(22, $board['counts']['important']);
        $this->assertSame(20, $board['counts']['overdue']);
        $this->assertSame(30, $board['counts']['today']); // urgent + important
        $this->assertSame(50, $board['counts']['actionable']); // all human

        $index = $this->get($this->crmUrl());
        $index->assertOk();
        $index->assertSee('المطلوب منك النهارده', false);
        $index->assertSee('متأخرين / محتاجين متابعة', false);
        $index->assertSee('إجمالي يحتاج فعلك: 50', false);
    }
}
