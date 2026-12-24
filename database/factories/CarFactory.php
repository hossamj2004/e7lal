<?php

namespace Database\Factories;

use App\Models\Car;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Car>
 */
class CarFactory extends Factory
{
    protected $model = Car::class;

    public function definition(): array
    {
        return [
            'brand' => $this->faker->randomElement(['هيونداي', 'تويوتا', 'كيا', 'نيسان']),
            'model' => $this->faker->randomElement(['إلنترا', 'كورولا', 'سيراتو', 'صني']),
            'year' => $this->faker->numberBetween(2015, 2024),
            'color' => $this->faker->randomElement(['أبيض', 'أسود', 'رمادي', 'فضي']),
            'mileage' => $this->faker->numberBetween(10000, 180000),
            'fuel_type' => 'petrol',
            'transmission' => 'automatic',
            'price' => $this->faker->numberBetween(250000, 1200000),
            'description' => 'سيارة بحالة ممتازة',
            'images' => [],
            'status' => 'available',
        ];
    }
}
