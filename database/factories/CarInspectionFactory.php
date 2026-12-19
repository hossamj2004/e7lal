<?php

namespace Database\Factories;

use App\Models\CarInspection;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CarInspection>
 */
class CarInspectionFactory extends Factory
{
    protected $model = CarInspection::class;

    public function definition(): array
    {
        $bodyPaint = [];
        foreach (array_keys(CarInspection::allBodyParts()) as $part) {
            $bodyPaint[$part] = fake()->randomElement(array_keys(CarInspection::PAINT_OPTIONS));
        }

        $mechanical = [];
        foreach (array_keys(CarInspection::MECHANICAL_ITEMS) as $item) {
            $mechanical[$item] = [
                'status' => fake()->randomElement(array_keys(CarInspection::MECHANICAL_STATUSES)),
                'note' => fake()->optional(0.3)->sentence(),
            ];
        }

        return [
            'user_id' => User::factory(),
            'car_name' => fake()->randomElement(['هيونداي النترا', 'تويوتا كورولا', 'شيفروليه أوبترا', 'كيا سيراتو']),
            'owner_phone' => '01' . fake()->numerify('#########'),
            'body_paint' => $bodyPaint,
            'mechanical' => $mechanical,
            'general_notes' => fake()->optional()->sentence(),
            'share_token' => Str::random(40),
        ];
    }
}
