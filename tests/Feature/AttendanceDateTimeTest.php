<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceDateTimeTest extends TestCase
{
    use RefreshDatabase;

    // 現在の日時が指定した形式で表示される
    public function test_current_datetime_is_displayed_in_correct_format(): void
    {
        $this->withoutVite();

        $user = User::factory()->create([
            'role' => 'user',
        ]);

        $now = now()->setDate(2026, 12, 24)->setTime(9, 30, 0);

        $this->travelTo($now);

        $response = $this->actingAs($user)
            ->get('/attendance');

        $response->assertOk();

        $response->assertViewHas('formattedDate', '2026年12月24日');
        $response->assertViewHas('formattedTime', '09:30');
    }
}
