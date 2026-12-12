<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Room> */
class RoomFactory extends Factory
{
    public function definition(): array
    {
        $name = ucfirst($this->faker->unique()->word()).' '.$this->faker->unique()->numberBetween(1, 99999);

        return [
            'slug' => Str::slug($name),
            'name' => $name,
            'type' => 'Chambre double',
            'surface_m2' => 22,
            'bed_setup' => 'lit 160',
            'max_adults' => 2,
            'max_children' => 1,
            'max_guests' => 3,
            'base_price_cents' => 140000,
            'is_published' => true,
            'position' => 0,
        ];
    }

    public function withUnits(int $count = 1): static
    {
        return $this->afterCreating(function (Room $room) use ($count): void {
            for ($i = 1; $i <= $count; $i++) {
                $room->units()->create(['code' => (string) $i]);
            }
        });
    }
}
