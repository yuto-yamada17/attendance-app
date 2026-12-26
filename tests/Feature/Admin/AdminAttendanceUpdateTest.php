<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Breaktime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttendanceUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    // 選択した勤怠情報が詳細画面に正しく表示されることを確認
    public function test_selected_attendance_data_is_displayed_on_detail_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $user = User::factory()->create([
            'role' => 'user',
            'name' => 'テストユーザー',
        ]);

        $attendance = $this->createAttendance($user);

        Breaktime::create([
            'attendance_id' => $attendance->id,
            'break_start' => '12:00',
            'break_end' => '13:00',
        ]);

        $response = $this->actingAs($admin)
            ->get("/admin/attendance/{$attendance->id}");

        $response->assertOk();
        $response->assertViewIs('user.user-detail');

        $response->assertSee('テストユーザー');
        $response->assertSee('09:00');
        $response->assertSee('18:00');
        $response->assertSee('12:00');
        $response->assertSee('13:00');

        $response->assertViewHas('data', function ($data) use ($attendance) {
            return $data['id'] === $attendance->id
                && $data['year'] === '2026年'
                && $data['date'] === '12月15日'
                && $data['clock_in'] === '09:00'
                && $data['clock_out'] === '18:00'
                && $data['breaks'][0]['break_in'] === '12:00'
                && $data['breaks'][0]['break_out'] === '13:00';
        });
    }

    // 出勤時間が退勤時間より後の場合、バリデーションエラーが表示されることを確認
    public function test_error_is_displayed_when_clock_in_is_after_clock_out(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $user = User::factory()->create(['role' => 'user']);

        $attendance = $this->createAttendance($user);

        $response = $this->from("/admin/attendance/{$attendance->id}")
            ->actingAs($admin)
            ->post("/attendance/{$attendance->id}", [
                'new_clock_in' => '19:00',
                'new_clock_out' => '18:00',
                'new_break_in' => [],
                'new_break_out' => [],
                'comment' => '勤務時間の修正',
            ]);

        $response->assertSessionHasErrors('new_clock_out');

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'clock_in' => '09:00',
            'clock_out' => '18:00',
        ]);
    }

    // 休憩開始時間が退勤時間より後の場合、バリデーションエラーが表示されることを確認
    public function test_error_is_displayed_when_break_start_is_after_clock_out(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $user = User::factory()->create(['role' => 'user']);

        $attendance = $this->createAttendance($user);

        $response = $this->from("/admin/attendance/{$attendance->id}")
            ->actingAs($admin)
            ->post("/attendance/{$attendance->id}", [
                'new_clock_in' => '09:00',
                'new_clock_out' => '18:00',
                'new_break_in' => ['19:00'],
                'new_break_out' => ['17:00'],
                'comment' => '休憩時間の修正',
            ]);

        $response->assertSessionHasErrors('new_break_in.0');

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'clock_in' => '09:00',
            'clock_out' => '18:00',
        ]);
    }

    // 休憩終了時間が退勤時間より後の場合、バリデーションエラーが表示されることを確認
    public function test_error_is_displayed_when_break_end_is_after_clock_out(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $user = User::factory()->create(['role' => 'user']);

        $attendance = $this->createAttendance($user);

        $response = $this->from("/admin/attendance/{$attendance->id}")
            ->actingAs($admin)
            ->post("/attendance/{$attendance->id}", [
                'new_clock_in' => '09:00',
                'new_clock_out' => '18:00',
                'new_break_in' => ['12:00'],
                'new_break_out' => ['19:00'],
                'comment' => '休憩時間の修正',
            ]);

        $response->assertSessionHasErrors('new_break_out.0');

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'clock_in' => '09:00',
            'clock_out' => '18:00',
        ]);
    }

    // 備考欄が未入力の場合、バリデーションエラーが表示されることを確認
    public function test_error_is_displayed_when_comment_is_empty(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $user = User::factory()->create(['role' => 'user']);

        $attendance = $this->createAttendance($user);

        $response = $this->from("/admin/attendance/{$attendance->id}")
            ->actingAs($admin)
            ->post("/attendance/{$attendance->id}", [
                'new_clock_in' => '09:00',
                'new_clock_out' => '18:00',
                'new_break_in' => [],
                'new_break_out' => [],
                'comment' => '',
            ]);

        $response->assertSessionHasErrors('comment');

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'clock_in' => '09:00',
            'clock_out' => '18:00',
        ]);
    }

    private function createAttendance(User $user): Attendance
    {
        return Attendance::create([
            'user_id' => $user->id,
            'date' => '2026-12-15',
            'clock_in' => '09:00',
            'clock_out' => '18:00',
        ]);
    }
}
