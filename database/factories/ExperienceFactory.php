<?php

namespace Database\Factories;

use App\Models\Experience;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Experience> */
class ExperienceFactory extends Factory
{
    public function definition(): array
    {
        $t = 'Expérience '.$this->faker->unique()->numberBetween(1, 99999);

        return [
            'slug' => Str::slug($t),
            'title' => $t,
            'duration_minutes' => 60,
            'price_cents' => 45000,
            'price_unit' => 'per_person',
            'is_bookable_as_extra' => true,
            'is_published' => true,
        ];
    }
}
