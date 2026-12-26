<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceListTest extends TestCase
{
    use RefreshDatabase;

    // 自分が行った勤怠情報がすべて表示される
    public function test_user_can_view_all_own_attendance_records(): void
    {
        $this->withoutVite();
        $this->travelTo(Carbon::create(2026, 12, 26, 10, 0));

        $user = User::factory()->create([
            'role' => 'user',
        ]);

        $otherUser = User::factory()->create([
            'role' => 'user',
        ]);

        $this->createAttendance($user, '2026-12-01', '09:00:00', '18:00:00');
        $this->createAttendance($user, '2026-12-02', '09:30:00', '18:30:00');

        $this->createAttendance($otherUser, '2026-12-03', '10:00:00', '19:00:00');

        $response = $this->actingAs($user)->get('/attendance/list');

        $response->assertOk();
        $response->assertSee('12/01');
        $response->assertSee('12/02');
        $response->assertSee('09:00');
        $response->assertSee('18:30');
        $response->assertDontSee('12/03');
        $response->assertDontSee('19:00');
    }

    // 勤怠一覧画面に現在の月が表示される
    public function test_current_month_is_displayed_in_attendance_list(): void
    {
        $this->withoutVite();
        $this->travelTo(Carbon::create(2026, 12, 26, 10, 0));

        $user = User::factory()->create([
            'role' => 'user',
        ]);

        $response = $this->actingAs($user)->get('/attendance/list');

        $response->assertOk();
        $response->assertSee('2026/12');
    }

    // 前月ボタンを押すと前月の勤怠情報が表示される
    public function test_previous_month_attendance_is_displayed(): void
    {
        $this->withoutVite();
        $this->travelTo(Carbon::create(2026, 12, 26, 10, 0));

        $user = User::factory()->create([
            'role' => 'user',
        ]);

        $this->createAttendance($user, '2026-11-15', '09:00:00', '18:00:00');
        $this->createAttendance($user, '2026-12-15', '10:00:00', '19:00:00');

        $response = $this->actingAs($user)->get('/attendance/list?date=2026-11');

        $response->assertOk();
        $response->assertSee('2026/11');
        $response->assertSee('11/15');
        $response->assertSee('09:00');
        $response->assertDontSee('12/15');
        $response->assertDontSee('19:00');
    }

    // 翌月ボタンを押すと翌月の勤怠情報が表示される
    public function test_next_month_attendance_is_displayed(): void
    {
        $this->withoutVite();
        $this->travelTo(Carbon::create(2026, 12, 26, 10, 0));

        $user = User::factory()->create([
            'role' => 'user',
        ]);

        $this->createAttendance($user, '2026-12-15', '09:00:00', '18:00:00');
        $this->createAttendance($user, '2027-01-15', '10:00:00', '19:00:00');

        $response = $this->actingAs($user)->get('/attendance/list?date=2027-01');

        $response->assertOk();
        $response->assertSee('2027/01');
        $response->assertSee('01/15');
        $response->assertSee('10:00');
        $response->assertDontSee('12/15');
        $response->assertDontSee('18:00');
    }

    // 詳細ボタンを押すと勤怠詳細画面に遷移する
    public function test_user_can_access_attendance_detail_from_list(): void
    {
        $this->withoutVite();

        $user = User::factory()->create([
            'role' => 'user',
        ]);

        $attendance = $this->createAttendance(
            $user,
            '2026-12-15',
            '09:00:00',
            '18:00:00'
        );

        $response = $this->actingAs($user)->get('/attendance/list');

        $response->assertOk();
        $response->assertSee('/attendance/' . $attendance->id, false);

        $detailResponse = $this->get('/attendance/' . $attendance->id);

        $detailResponse->assertRedirect(
            route('attendance.detail', ['id' => $attendance->id])
        );

        $this->get(route('attendance.detail', ['id' => $attendance->id]))
            ->assertOk()
            ->assertSee('勤怠詳細');
    }

    // 勤怠情報を作成
    private function createAttendance(
        User $user,
        string $date,
        string $clockIn,
        ?string $clockOut
    ): Attendance {
        return Attendance::create([
            'user_id' => $user->id,
            'date' => $date,
            'clock_in' => $clockIn,
            'clock_out' => $clockOut,
        ]);
    }
}
