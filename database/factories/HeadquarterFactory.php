<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class HeadquarterFactory extends Factory
{
    public function definition(): array
    {
        $cities = ['Unión','Esmeraldas', 'Quinindé', 'Quito', 'Guayaquil', 'Cuenca'];

        return [
            'name'    => 'Sede ' . $this->faker->randomElement($cities),
            'address' => $this->faker->address(),
            'phone'   => $this->faker->phoneNumber(),
        ];
    }
}