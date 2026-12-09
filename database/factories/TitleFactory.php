<?php

namespace Database\Factories;

use App\Models\Title;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Title>
 */
class TitleFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->sentence(3);

        return ['name' => $name, 'normalized_name' => Title::normalize($name)];
    }
}
