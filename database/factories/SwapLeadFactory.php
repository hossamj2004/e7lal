<?php

namespace Database\Factories;

use App\Models\SwapLead;
use App\Support\EgyptianPhone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SwapLead>
 */
class SwapLeadFactory extends Factory
{
    protected $model = SwapLead::class;

    public function definition(): array
    {
        $local = '01' . $this->faker->unique()->numerify('#########');

        return [
            'client_name' => $this->faker->name(),
            'phone' => $local,
            'phone_normalized' => EgyptianPhone::normalize($local),
            'source' => $this->faker->randomElement(array_keys(SwapLead::SOURCES)),
            'source_url' => null,
            'stage' => SwapLead::STAGE_NEW,
            'stage_entered_at' => now(),
            'car_title' => $this->faker->randomElement(['هيونداي إلنترا 2019', 'تويوتا كورولا 2018', 'كيا سيراتو 2020']),
            'car_specs' => 'حالة جيدة، فابريكا برا',
            'asking_price' => $this->faker->numberBetween(200000, 900000),
            'swap_type' => 'my_stock',
            'target_car_id' => null,
            'wanted_car' => null,
            'meeting_at' => null,
            'meeting_location' => null,
            'closed_reason' => null,
            'notes' => null,
            'exchange_request_id' => null,
        ];
    }

    public function contacted(): static
    {
        return $this->state(fn () => [
            'stage' => SwapLead::STAGE_CONTACTED,
            'stage_entered_at' => now(),
        ]);
    }

    public function closedLost(): static
    {
        return $this->state(fn () => [
            'stage' => SwapLead::STAGE_CLOSED_LOST,
            'closed_reason' => 'السعر مرتفع',
            'stage_entered_at' => now(),
        ]);
    }
}
