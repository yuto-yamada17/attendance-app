<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Attendance;

class BreaktimeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'attendance_id' => Attendance::factory(),
            'attendance_request_id' => null,
            'break_start' => fake()->dateTimeBetween('12:00', '13:00'),
            'break_end' => fake()->dateTimeBetween('13:00', '14:00'),
        ];
    }
}
