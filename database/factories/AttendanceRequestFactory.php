<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Attendance;

class AttendanceRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'attendance_id' => Attendance::factory(),
            'clock_in' => null,
            'clock_out' => null,
            'comment' => fake()->sentence(),
            'status' => 0,
            'approved_by' => null,
            'approved_at' => null,
        ];
    }
}
