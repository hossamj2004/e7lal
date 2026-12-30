<?php

namespace Database\Factories;

use App\Models\ContactMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContactMessage>
 */
class ContactMessageFactory extends Factory
{
    protected $model = ContactMessage::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'phone' => '01' . $this->faker->numerify('#########'),
            'email' => $this->faker->safeEmail(),
            'subject' => $this->faker->randomElement([
                'استفسار عن تبديل عربية',
                'طلب تقييم مجاني',
                'شكوى أو اقتراح',
                'استفسار عام',
                'موضوع آخر',
            ]),
            'message' => $this->faker->paragraph(),
            'ip' => $this->faker->ipv4(),
            'user_agent' => $this->faker->userAgent(),
            'is_read' => false,
        ];
    }

    public function read(): static
    {
        return $this->state(fn () => [
            'is_read' => true,
        ]);
    }
}
