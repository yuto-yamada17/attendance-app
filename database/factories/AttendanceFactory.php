<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\User;

class AttendanceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'date' => fake()->unique()->date(),
            'clock_in' => fake()->dateTimeBetween('08:00', '10:00'),
            'clock_out' => fake()->dateTimeBetween('17:00', '20:00'),
            'comment' => null,
        ];
    }
}
