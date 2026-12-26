<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Breaktime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceDetailTest extends TestCase
{
    use RefreshDatabase;

    // 名前がログインユーザーの氏名になっている
    public function test_user_name_is_displayed_in_attendance_detail(): void
    {
        $this->withoutVite();

        $user = User::factory()->create([
            'name' => 'テストユーザー',
            'role' => 'user',
        ]);

        $attendance = $this->createAttendance($user);

        $response = $this->actingAs($user)->get(
            route('attendance.detail', ['id' => $attendance->id])
        );

        $response->assertOk();
        $response->assertSee('value="テストユーザー"', false);
    }

    // 日付が選択した日付になっている
    public function test_selected_date_is_displayed_in_attendance_detail(): void
    {
        $this->withoutVite();

        $user = User::factory()->create([
            'role' => 'user',
        ]);

        $attendance = $this->createAttendance($user);

        $response = $this->actingAs($user)->get(
            route('attendance.detail', ['id' => $attendance->id])
        );

        $response->assertOk();
        $response->assertSee('value="2026年"', false);
        $response->assertSee('value="12月15日"', false);
    }

    // 出勤・退勤時間がログインユーザーの打刻と一致している
    public function test_clock_in_and_clock_out_times_are_displayed_correctly(): void
    {
        $this->withoutVite();

        $user = User::factory()->create([
            'role' => 'user',
        ]);

        $attendance = $this->createAttendance($user);

        $response = $this->actingAs($user)->get(
            route('attendance.detail', ['id' => $attendance->id])
        );

        $response->assertOk();
        $response->assertSee('value="09:00"', false);
        $response->assertSee('value="18:00"', false);
    }

    // 休憩時間がログインユーザーの打刻と一致している
    public function test_break_times_are_displayed_correctly(): void
    {
        $this->withoutVite();

        $user = User::factory()->create([
            'role' => 'user',
        ]);

        $attendance = $this->createAttendance($user);

        Breaktime::create([
            'attendance_id' => $attendance->id,
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        Breaktime::create([
            'attendance_id' => $attendance->id,
            'break_start' => '15:00:00',
            'break_end' => '15:30:00',
        ]);

        $response = $this->actingAs($user)->get(
            route('attendance.detail', ['id' => $attendance->id])
        );

        $response->assertOk();
        $response->assertSee('value="12:00"', false);
        $response->assertSee('value="13:00"', false);
        $response->assertSee('value="15:00"', false);
        $response->assertSee('value="15:30"', false);
    }

    // 勤怠情報を作成
    private function createAttendance(User $user): Attendance
    {
        return Attendance::create([
            'user_id' => $user->id,
            'date' => '2026-12-15',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);
    }
}
