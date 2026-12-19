<?php

namespace Tests\Feature;

use App\Models\CarInspection;
use App\Models\User;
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

    private function adminUser(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_guest_cannot_access_inspections_index(): void
    {
        $response = $this->get(route('admin.inspections.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_create_inspection(): void
    {
        $admin = $this->adminUser();

        $response = $this->actingAs($admin)->post(route('admin.inspections.store'), $this->validPayload());

        $inspection = CarInspection::first();
        $this->assertNotNull($inspection);
        $response->assertRedirect(route('admin.inspections.show', $inspection));

        $this->assertDatabaseHas('car_inspections', [
            'car_name' => 'هيونداي النترا 2019',
            'owner_phone' => '01012345678',
            'user_id' => $admin->id,
        ]);
        $this->assertNotEmpty($inspection->share_token);
        $this->assertSame('factory', $inspection->body_paint['hood']);
        $this->assertSame('good', $inspection->mechanical['engine']['status']);
    }

    public function test_inspections_can_be_listed_and_searched(): void
    {
        $admin = $this->adminUser();

        CarInspection::factory()->create([
            'user_id' => $admin->id,
            'car_name' => 'تويوتا كورولا',
            'owner_phone' => '01111111111',
        ]);
        CarInspection::factory()->create([
            'user_id' => $admin->id,
            'car_name' => 'كيا سيراتو',
            'owner_phone' => '01222222222',
        ]);

        $list = $this->actingAs($admin)->get(route('admin.inspections.index'));
        $list->assertOk();
        $list->assertSee('تويوتا كورولا');
        $list->assertSee('كيا سيراتو');

        $byName = $this->actingAs($admin)->get(route('admin.inspections.index', ['q' => 'تويوتا']));
        $byName->assertOk();
        $byName->assertSee('تويوتا كورولا');
        $byName->assertDontSee('كيا سيراتو');

        $byPhone = $this->actingAs($admin)->get(route('admin.inspections.index', ['q' => '01222222222']));
        $byPhone->assertOk();
        $byPhone->assertSee('كيا سيراتو');
        $byPhone->assertDontSee('تويوتا كورولا');
    }

    public function test_inspection_details_are_visible_internally_including_phone(): void
    {
        $admin = $this->adminUser();
        $inspection = CarInspection::factory()->create([
            'user_id' => $admin->id,
            'car_name' => 'شيفروليه أوبترا',
            'owner_phone' => '01555555555',
            'general_notes' => 'ملاحظة داخلية',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.inspections.show', $inspection));

        $response->assertOk();
        $response->assertSee('شيفروليه أوبترا');
        $response->assertSee('01555555555');
        $response->assertSee('ملاحظة داخلية');
        $response->assertSee('نسخ الرابط');
        $response->assertSee('مشاركة على واتساب');
    }

    public function test_inspection_can_be_edited(): void
    {
        $admin = $this->adminUser();
        $inspection = CarInspection::factory()->create([
            'user_id' => $admin->id,
            'car_name' => 'نيسان صني',
            'owner_phone' => '01000000000',
        ]);

        $payload = $this->validPayload([
            'car_name' => 'نيسان صني معدّلة',
            'owner_phone' => '01999999999',
            'general_notes' => 'تم التحديث',
        ]);
        $payload['body_paint']['hood'] = 'spray_with_filler';
        $payload['mechanical']['engine'] = [
            'status' => 'needs_service',
            'note' => 'صوت خفيف',
        ];

        $response = $this->actingAs($admin)
            ->put(route('admin.inspections.update', $inspection), $payload);

        $response->assertRedirect(route('admin.inspections.show', $inspection));

        $inspection->refresh();
        $this->assertSame('نيسان صني معدّلة', $inspection->car_name);
        $this->assertSame('01999999999', $inspection->owner_phone);
        $this->assertSame('spray_with_filler', $inspection->body_paint['hood']);
        $this->assertSame('needs_service', $inspection->mechanical['engine']['status']);
        $this->assertSame('صوت خفيف', $inspection->mechanical['engine']['note']);
        $this->assertSame('تم التحديث', $inspection->general_notes);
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
        $response->assertSee('نسخ الرابط');
        $response->assertSee('مشاركة على واتساب');
        $response->assertDontSee('01777777777');
        $response->assertDontSee('تليفون صاحب العربية');
    }

    public function test_invalid_share_token_returns_not_found(): void
    {
        $response = $this->get(route('inspections.share', 'not-a-real-token'));

        $response->assertNotFound();
    }

    public function test_create_form_requires_core_fields(): void
    {
        $admin = $this->adminUser();

        $response = $this->actingAs($admin)
            ->from(route('admin.inspections.create'))
            ->post(route('admin.inspections.store'), []);

        $response->assertRedirect(route('admin.inspections.create'));
        $response->assertSessionHasErrors(['car_name', 'owner_phone', 'body_paint', 'mechanical']);
    }
}
