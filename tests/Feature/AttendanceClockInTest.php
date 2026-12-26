<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Attendance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceClockInTest extends TestCase
{
    use RefreshDatabase;

    // 出勤処理が正常にできる
    public function test_user_can_clock_in(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
        ]);

        $this->travelTo(now()->setTime(9, 0, 0));

        $response = $this->actingAs($user)
            ->post('/attendance', [
                'action' => 'clock_in',
            ]);

        $response->assertRedirect(route('attendance.index'));

        $this->assertDatabaseHas('attendances', [
            'user_id' => $user->id,
            'date' => today()->toDateString(),
            'clock_in' => '09:00:00',
            'clock_out' => null,
        ]);
    }

    // 出勤は一日一回のみできる
    public function test_user_cannot_clock_in_twice_in_one_day(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
        ]);

        $this->travelTo(now()->setTime(9, 0, 0));

        Attendance::create([
            'user_id' => $user->id,
            'date' => today(),
            'clock_in' => '09:00:00',
            'clock_out' => null,
        ]);

        $response = $this->actingAs($user)
            ->from('/attendance')
            ->post('/attendance', [
                'action' => 'clock_in',
            ]);

        $response->assertRedirect('/attendance');
        $response->assertSessionHasErrors('action');

        $this->assertDatabaseCount('attendances', 1);
    }


    // 出勤時刻が勤怠一覧画面に表示される
    public function test_clock_in_time_is_displayed_in_attendance_list(): void
    {
        $this->withoutVite();

        $user = User::factory()->create([
            'role' => 'user',
        ]);

        Attendance::create([
            'user_id' => $user->id,
            'date' => today(),
            'clock_in' => '09:00:00',
            'clock_out' => null,
        ]);

        $response = $this->actingAs($user)->get('/attendance/list');

        $response->assertOk();
        $response->assertSee('09:00');
    }
}
