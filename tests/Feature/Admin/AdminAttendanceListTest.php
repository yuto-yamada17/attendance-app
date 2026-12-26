<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Breaktime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttendanceListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    // その日に出勤した全ユーザーの勤怠情報が正確に表示されることを確認
    public function test_admin_can_view_all_users_attendance_records_for_the_day(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $user1 = User::factory()->create([
            'role' => 'user',
            'name' => 'テストユーザー1',
        ]);

        $user2 = User::factory()->create([
            'role' => 'user',
            'name' => 'テストユーザー2',
        ]);

        $otherUser = User::factory()->create([
            'role' => 'user',
            'name' => '別日のユーザー',
        ]);

        $attendance1 = $this->createAttendance(
            $user1,
            '2026-12-27',
            '09:00',
            '18:00'
        );

        $attendance2 = $this->createAttendance(
            $user2,
            '2026-12-27',
            '10:00',
            '17:00'
        );

        $this->createAttendance(
            $otherUser,
            '2026-12-26',
            '08:00',
            '16:00'
        );

        Breaktime::create([
            'attendance_id' => $attendance1->id,
            'break_start' => '12:00',
            'break_end' => '13:00',
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/list?date=2026-12-27');

        $response->assertOk();
        $response->assertViewIs('admin.admin-attendance-list');

        $response->assertSee('テストユーザー1');
        $response->assertSee('テストユーザー2');

        $response->assertSee('09:00');
        $response->assertSee('18:00');
        $response->assertSee('10:00');
        $response->assertSee('17:00');

        $response->assertDontSee('別日のユーザー');

        $response->assertViewHas('attendanceRecords', function ($records) use ($attendance1, $attendance2) {
            return $records->count() === 2
                && $records->contains('id', $attendance1->id)
                && $records->contains('id', $attendance2->id);
        });
    }

    // 勤怠一覧画面に現在の日付が表示されることを確認
    public function test_current_date_is_displayed_on_attendance_list(): void
    {
        $this->travelTo(now()->parse('2026-12-27 10:00:00'));

        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/list');

        $response->assertOk();
        $response->assertSee('2026年12月27日');
        $response->assertSee('2026/12/27');
    }

    // 前日ボタンを押すと前日の勤怠情報が表示されることを確認
    public function test_previous_day_attendance_is_displayed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $user1 = User::factory()->create([
            'role' => 'user',
            'name' => '前日のユーザー',
        ]);

        $user2 = User::factory()->create([
            'role' => 'user',
            'name' => '当日のユーザー',
        ]);

        $this->createAttendance(
            $user1,
            '2026-12-26',
            '09:00',
            '18:00'
        );

        $this->createAttendance(
            $user2,
            '2026-12-27',
            '10:00',
            '17:00'
        );

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/list?date=2026-12-26');

        $response->assertOk();
        $response->assertSee('2026年12月26日');
        $response->assertSee('前日のユーザー');
        $response->assertDontSee('当日のユーザー');
    }

    // 翌日ボタンを押すと翌日の勤怠情報が表示されることを確認
    public function test_next_day_attendance_is_displayed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $user1 = User::factory()->create([
            'role' => 'user',
            'name' => '当日のユーザー',
        ]);

        $user2 = User::factory()->create([
            'role' => 'user',
            'name' => '翌日のユーザー',
        ]);

        $this->createAttendance(
            $user1,
            '2026-12-27',
            '09:00',
            '18:00'
        );

        $this->createAttendance(
            $user2,
            '2026-12-28',
            '10:00',
            '17:00'
        );

        $response = $this->actingAs($admin)
            ->get('/admin/attendance/list?date=2026-12-28');

        $response->assertOk();
        $response->assertSee('2026年12月28日');
        $response->assertSee('翌日のユーザー');
        $response->assertDontSee('当日のユーザー');
    }

    private function createAttendance(
        User $user,
        string $date,
        string $clockIn,
        string $clockOut
    ): Attendance {
        return Attendance::create([
            'user_id' => $user->id,
            'date' => $date,
            'clock_in' => $clockIn,
            'clock_out' => $clockOut,
        ]);
    }
}
