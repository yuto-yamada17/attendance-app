<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Attendance;
use App\Models\Breaktime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceClockOutTest extends TestCase
{
    use RefreshDatabase;

    // 退勤処理が正常にできる
    public function test_user_can_clock_out(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
        ]);

        Attendance::create([
            'user_id' => $user->id,
            'date' => today(),
            'clock_in' => '09:00:00',
            'clock_out' => null,
        ]);

        $this->travelTo(now()->setTime(18, 0, 0));

        $response = $this->actingAs($user)
            ->post('/attendance', [
                'action' => 'clock_out',
            ]);

        $response->assertRedirect(route('attendance.index'));

        $this->assertDatabaseHas('attendances', [
            'user_id' => $user->id,
            'clock_out' => '18:00:00',
        ]);
    }

    // 休憩中は退勤できない
    public function test_user_cannot_clock_out_during_break(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
        ]);

        $attendance = Attendance::create([
            'user_id' => $user->id,
            'date' => today(),
            'clock_in' => '09:00:00',
            'clock_out' => null,
        ]);

        Breaktime::create([
            'attendance_id' => $attendance->id,
            'break_start' => '12:00:00',
            'break_end' => null,
        ]);

        $this->travelTo(now()->setTime(12, 30, 0));

        $response = $this->actingAs($user)
            ->from('/attendance')
            ->post('/attendance', [
                'action' => 'clock_out',
            ]);

        $response->assertRedirect('/attendance');
        $response->assertSessionHasErrors('action');

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'clock_out' => null,
        ]);
    }
}
