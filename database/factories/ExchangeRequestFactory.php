<?php

namespace Database\Factories;

use App\Models\ExchangeRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExchangeRequest>
 */
class ExchangeRequestFactory extends Factory
{
    protected $model = ExchangeRequest::class;

    public function definition(): array
    {
        return [
            'car_model' => $this->faker->randomElement(['هيونداي إلنترا 2018', 'تويوتا يارس 2017']),
            'car_price' => $this->faker->numberBetween(200000, 700000),
            'desired_price_range' => '400-500 ألف',
            'location' => $this->faker->randomElement(['القاهرة', 'الجيزة', 'الإسكندرية']),
            'ad_link' => 'https://example.com/ad/' . $this->faker->unique()->numerify('####'),
            'phone' => '01' . $this->faker->unique()->numerify('#########'),
            'user_id' => null,
            'is_favorite' => false,
            'admin_notes' => null,
            'status' => 'pending',
            'responded_at' => null,
        ];
    }
}
