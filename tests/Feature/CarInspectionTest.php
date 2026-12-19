<?php

namespace Tests\Feature;

use App\Models\CarInspection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarInspectionTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(array $overrides = []): array
    {
        $bodyPaint = [];
        foreach (array_keys(CarInspection::allBodyParts()) as $part) {
            $bodyPaint[$part] = 'factory';
        }

        $mechanical = [];
        foreach (array_keys(CarInspection::MECHANICAL_ITEMS) as $item) {
            $mechanical[$item] = [
                'status' => 'good',
                'note' => '',
            ];
        }

        return array_merge([
            'car_name' => 'هيونداي النترا 2019',
            'owner_phone' => '01012345678',
            'body_paint' => $bodyPaint,
            'mechanical' => $mechanical,
            'general_notes' => 'عربية نظيفة',
        ], $overrides);
    }

    public function test_guest_can_access_inspections_index_and_create_form(): void
    {
        $index = $this->get(route('inspections.index'));
        $index->assertOk();
        $index->assertSee('كشوفات السيارات المحفوظة');

        $create = $this->get(route('inspections.create'));
        $create->assertOk();
        $create->assertSee('كشف عربية جديد');
        $create->assertSee('فابريكا بالكامل من برا');
        $create->assertSee('inspection-table');
        $create->assertSee('table-layout: fixed');
        $create->assertDontSee('min-width: 140px');
        $create->assertDontSee('min-width: 110px');
        $create->assertDontSee('table-responsive');

        // Detailed engine-bay & trunk split
        $create->assertSee('كرتيرة يمين');
        $create->assertSee('ستارة الحوض');
        $create->assertSee('حلة / حوض الشنطة');
        $create->assertDontSee('name="body_paint[engine_bay]"');
        $create->assertDontSee('name="body_paint[trunk_bay]"');

        // WebP hatchback diagrams (cache-busted URLs)
        $create->assertSee('part-diagram-img');
        $create->assertSee('imgs/inspections/hood.webp?v=');
        $create->assertSee('imgs/inspections/apron_right.webp?v=');
        $create->assertSee('imgs/inspections/trunk_well.webp?v=');
        $create->assertSee('imgs/inspections/front_pillar_right.webp?v=');
        $create->assertSee('imgs/inspections/sill_left.webp?v=');
        $this->assertStringContainsString('loading="lazy"', $create->getContent());
        $this->assertStringContainsString('decoding="async"', $create->getContent());
        $this->assertFileExists(public_path('imgs/inspections/hood.webp'));
        $this->assertFileExists(public_path('imgs/inspections/front_pillar_right.webp'));
        $this->assertStringContainsString('?v=', CarInspection::partImageUrl('hood'));

        // رد على البارد only on interior
        $create->assertSee('رد على البارد');
        $create->assertSee('رد على البارد بالكامل');
        $create->assertSee('name="body_paint[apron_right]"', false);
        $this->assertStringContainsString('id="paint_apron_right_cold_repair"', $create->getContent());
        $this->assertStringNotContainsString('id="paint_hood_cold_repair"', $create->getContent());
        $create->assertSee('inspection-table-interior');
        $create->assertSee('inspection-table-exterior');
    }

    public function test_cold_repair_accepted_on_interior_and_rejected_on_exterior(): void
    {
        $payload = $this->validPayload();
        $payload['body_paint']['apron_right'] = 'cold_repair';
        $payload['body_paint']['sill_left'] = 'cold_repair';

        $ok = $this->post(route('inspections.store'), $payload);
        $ok->assertRedirect();
        $inspection = CarInspection::first();
        $this->assertSame('cold_repair', $inspection->body_paint['apron_right']);
        $this->assertSame('رد على البارد', $inspection->paintLabel('apron_right'));
        $this->assertSame('text-bg-info', CarInspection::paintBadgeClass('cold_repair'));

        $show = $this->get(route('inspections.show', $inspection));
        $show->assertOk();
        $show->assertSee('رد على البارد');
        $show->assertSee('imgs/inspections/apron_right.webp?v=');

        // cold_repair on exterior must fail validation
        $bad = $this->validPayload();
        $bad['body_paint']['hood'] = 'cold_repair';

        $this->from(route('inspections.create'))
            ->post(route('inspections.store'), $bad)
            ->assertRedirect(route('inspections.create'))
            ->assertSessionHasErrors('body_paint.hood');

        $this->assertSame(1, CarInspection::count());
    }

    public function test_legacy_engine_bay_and_trunk_values_fill_new_parts_on_edit_and_show(): void
    {
        $bodyPaint = [];
        foreach (array_keys(CarInspection::EXTERIOR_PARTS) as $part) {
            $bodyPaint[$part] = 'factory';
        }
        foreach (['front_pillar_right', 'front_pillar_left', 'middle_pillar_right', 'middle_pillar_left', 'rear_pillar_right', 'rear_pillar_left', 'sill_right', 'sill_left'] as $part) {
            $bodyPaint[$part] = 'factory';
        }
        $bodyPaint['engine_bay'] = 'spray_with_filler';
        $bodyPaint['trunk_bay'] = 'spray_no_filler';

        $mechanical = [];
        foreach (array_keys(CarInspection::MECHANICAL_ITEMS) as $item) {
            $mechanical[$item] = ['status' => 'good', 'note' => null];
        }

        $inspection = CarInspection::factory()->create([
            'car_name' => 'عربية قديمة',
            'body_paint' => $bodyPaint,
            'mechanical' => $mechanical,
        ]);

        $this->assertSame('spray_with_filler', $inspection->paintValue('apron_right'));
        $this->assertSame('spray_no_filler', $inspection->paintValue('trunk_well'));

        $edit = $this->get(route('inspections.edit', $inspection));
        $edit->assertOk();
        $this->assertMatchesRegularExpression(
            '/id="paint_apron_right_spray_with_filler"[^>]*\bchecked\b|\bchecked\b[^>]*id="paint_apron_right_spray_with_filler"/',
            $edit->getContent()
        );

        $show = $this->get(route('inspections.show', $inspection));
        $show->assertOk();
        $show->assertSee('part-diagram-img');
        $show->assertSee('imgs/inspections/radiator_support.webp?v=');

        $share = $this->get(route('inspections.share', $inspection->share_token));
        $share->assertOk();
        $share->assertSee('imgs/inspections/trunk_well.webp?v=');
    }

    public function test_new_inspection_persists_split_engine_bay_and_trunk_parts(): void
    {
        $payload = $this->validPayload();
        $payload['body_paint']['apron_right'] = 'spray_with_filler';
        $payload['body_paint']['trunk_well'] = 'spray_no_filler';

        $this->post(route('inspections.store'), $payload)->assertRedirect();

        $inspection = CarInspection::first();
        $this->assertSame('spray_with_filler', $inspection->body_paint['apron_right']);
        $this->assertSame('spray_no_filler', $inspection->body_paint['trunk_well']);
        $this->assertArrayNotHasKey('engine_bay', $inspection->body_paint);
        $this->assertArrayNotHasKey('trunk_bay', $inspection->body_paint);
    }

    public function test_legacy_admin_inspection_urls_redirect_to_public_routes(): void
    {
        $this->get('/admin/inspections')->assertRedirect('/inspections');
        $this->get('/admin/inspections/create')->assertRedirect('/inspections/create');

        $inspection = CarInspection::factory()->create();

        $this->get('/admin/inspections/' . $inspection->id)
            ->assertRedirect(route('inspections.show', $inspection));
        $this->get('/admin/inspections/' . $inspection->id . '/edit')
            ->assertRedirect(route('inspections.edit', $inspection));
    }

    public function test_guest_can_create_inspection_without_login(): void
    {
        $response = $this->post(route('inspections.store'), $this->validPayload());

        $inspection = CarInspection::first();
        $this->assertNotNull($inspection);
        $response->assertRedirect(route('inspections.show', $inspection));

        $this->assertDatabaseHas('car_inspections', [
            'car_name' => 'هيونداي النترا 2019',
            'owner_phone' => '01012345678',
            'user_id' => null,
        ]);
        $this->assertSame('factory', $inspection->body_paint['hood']);
        $this->assertSame('good', $inspection->mechanical['engine']['status']);
    }

    public function test_guest_can_list_and_search_inspections(): void
    {
        CarInspection::factory()->create([
            'car_name' => 'تويوتا كورولا',
            'owner_phone' => '01111111111',
        ]);
        CarInspection::factory()->create([
            'car_name' => 'كيا سيراتو',
            'owner_phone' => '01222222222',
        ]);

        $list = $this->get(route('inspections.index'));
        $list->assertOk();
        $list->assertSee('تويوتا كورولا');
        $list->assertSee('كيا سيراتو');

        $byName = $this->get(route('inspections.index', ['q' => 'تويوتا']));
        $byName->assertOk();
        $byName->assertSee('تويوتا كورولا');
        $byName->assertDontSee('كيا سيراتو');

        $byPhone = $this->get(route('inspections.index', ['q' => '01222222222']));
        $byPhone->assertOk();
        $byPhone->assertSee('كيا سيراتو');
        $byPhone->assertDontSee('تويوتا كورولا');
    }

    public function test_guest_can_view_inspection_details_including_phone(): void
    {
        $inspection = CarInspection::factory()->create([
            'car_name' => 'شيفروليه أوبترا',
            'owner_phone' => '01555555555',
            'general_notes' => 'ملاحظة داخلية',
        ]);

        $response = $this->get(route('inspections.show', $inspection));

        $response->assertOk();
        $response->assertSee('شيفروليه أوبترا');
        $response->assertSee('01555555555');
        $response->assertSee('ملاحظة داخلية');
        $response->assertSee('نسخ الرابط');
        $response->assertSee('مشاركة على واتساب');
    }

    public function test_guest_can_edit_and_update_inspection(): void
    {
        $inspection = CarInspection::factory()->create([
            'car_name' => 'نيسان صني',
            'owner_phone' => '01000000000',
        ]);

        $edit = $this->get(route('inspections.edit', $inspection));
        $edit->assertOk();
        $edit->assertSee('نيسان صني');

        $payload = $this->validPayload([
            'car_name' => 'نيسان صني معدّلة',
            'owner_phone' => '01999999999',
            'general_notes' => 'تم التحديث',
        ]);
        $payload['body_paint']['hood'] = 'spray_with_filler';
        $payload['body_paint']['front_pillar_right'] = 'cold_repair';
        $payload['mechanical']['engine'] = [
            'status' => 'needs_service',
            'note' => 'صوت خفيف',
        ];

        $response = $this->put(route('inspections.update', $inspection), $payload);
        $response->assertRedirect(route('inspections.show', $inspection));

        $inspection->refresh();
        $this->assertSame('نيسان صني معدّلة', $inspection->car_name);
        $this->assertSame('spray_with_filler', $inspection->body_paint['hood']);
        $this->assertSame('cold_repair', $inspection->body_paint['front_pillar_right']);
        $this->assertSame('needs_service', $inspection->mechanical['engine']['status']);
    }

    public function test_guest_can_delete_inspection(): void
    {
        $inspection = CarInspection::factory()->create(['car_name' => 'فيات تيبو']);

        $response = $this->delete(route('inspections.destroy', $inspection));

        $response->assertRedirect(route('inspections.index'));
        $this->assertDatabaseMissing('car_inspections', ['id' => $inspection->id]);
    }

    public function test_public_share_page_hides_owner_phone(): void
    {
        $inspection = CarInspection::factory()->create([
            'car_name' => 'هيونداي اكسنت',
            'owner_phone' => '01777777777',
            'general_notes' => 'تقرير عام',
        ]);

        $response = $this->get(route('inspections.share', $inspection->share_token));

        $response->assertOk();
        $response->assertSee('هيونداي اكسنت');
        $response->assertSee('تقرير عام');
        $response->assertSee('imgs/inspections/hood.webp?v=');
        $response->assertDontSee('01777777777');
        $response->assertDontSee('تليفون صاحب العربية');
    }

    public function test_invalid_share_token_returns_not_found(): void
    {
        $this->get(route('inspections.share', 'not-a-real-token'))->assertNotFound();
    }

    public function test_create_form_requires_core_fields_without_login_redirect(): void
    {
        $response = $this
            ->from(route('inspections.create'))
            ->post(route('inspections.store'), []);

        $response->assertRedirect(route('inspections.create'));
        $response->assertSessionHasErrors(['car_name', 'owner_phone', 'body_paint', 'mechanical']);
        $this->assertFalse($response->isRedirect(route('login')));
    }
}
