<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStaffTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * スタッフ一覧画面に一般ユーザーが表示され、管理者が表示されないことを確認する
     */
    public function test_admin_can_view_staff_list(): void
    {
        $admin = User::factory()->create([
            'name' => '管理者',
            'email' => 'admin@example.com',
            'role' => 'admin',
        ]);

        $user1 = User::factory()->create([
            'name' => '一般ユーザー1',
            'email' => 'user1@example.com',
            'role' => 'user',
        ]);

        $user2 = User::factory()->create([
            'name' => '一般ユーザー2',
            'email' => 'user2@example.com',
            'role' => 'user',
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/staff/list');

        $response->assertOk();
        $response->assertViewIs('admin.staff-list');
        $response->assertSee('一般ユーザー1');
        $response->assertSee('一般ユーザー2');
        $response->assertDontSee('管理者');
    }

    /**
     * スタッフ別月次勤怠一覧画面に、指定したスタッフの勤怠情報が表示されることを確認する
     */
    public function test_admin_can_view_staff_monthly_attendance(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $staff = User::factory()->create([
            'name' => '対象スタッフ',
            'role' => 'user',
        ]);

        $otherStaff = User::factory()->create([
            'name' => '別スタッフ',
            'role' => 'user',
        ]);

        $attendance = $this->createAttendance(
            $staff,
            '2026-12-15',
            '09:00:00',
            '18:00:00'
        );

        $this->createAttendance(
            $otherStaff,
            '2026-12-15',
            '10:00:00',
            '19:00:00'
        );

        $response = $this->actingAs($admin)
            ->get("/admin/attendance/staff/{$staff->id}?date=2026-12");

        $response->assertOk();
        $response->assertViewIs('admin.staff-attendance-list');
        $response->assertSee('対象スタッフ');
        $response->assertSee('09:00');
        $response->assertSee('18:00');
        $response->assertDontSee('別スタッフ');
        $response->assertViewHas('formattedAttendanceRecords', function ($records) use ($attendance) {
            return $records->contains('id', $attendance->id);
        });
    }

    /**
     * 前月ボタンから前月の勤怠一覧を表示できることを確認する
     */
    public function test_admin_can_view_previous_month_attendance(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $staff = User::factory()->create([
            'role' => 'user',
        ]);

        $attendance = $this->createAttendance(
            $staff,
            '2026-11-15',
            '09:00:00',
            '18:00:00'
        );

        $response = $this->actingAs($admin)
            ->get("/admin/attendance/staff/{$staff->id}?date=2026-11");

        $response->assertOk();
        $response->assertViewHas('formattedAttendanceRecords', function ($records) use ($attendance) {
            return $records->contains('id', $attendance->id);
        });
    }

    /**
     * 翌月ボタンから翌月の勤怠一覧を表示できることを確認する
     */
    public function test_admin_can_view_next_month_attendance(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $staff = User::factory()->create([
            'role' => 'user',
        ]);

        $attendance = $this->createAttendance(
            $staff,
            '2027-01-15',
            '09:00:00',
            '18:00:00'
        );

        $response = $this->actingAs($admin)
            ->get("/admin/attendance/staff/{$staff->id}?date=2027-01");

        $response->assertOk();
        $response->assertViewHas('formattedAttendanceRecords', function ($records) use ($attendance) {
            return $records->contains('id', $attendance->id);
        });
    }

    /**
     * スタッフ別月次勤怠一覧から勤怠詳細画面へ遷移できることを確認する
     */
    public function test_admin_can_access_attendance_detail_from_staff_monthly_list(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $staff = User::factory()->create([
            'role' => 'user',
        ]);

        $attendance = $this->createAttendance(
            $staff,
            '2026-12-15',
            '09:00:00',
            '18:00:00'
        );

        $response = $this->actingAs($admin)
            ->get("/admin/attendance/staff/{$staff->id}?date=2026-12");

        $response->assertOk();

        // Bladeのリンク先が旧URLのままであることを確認する
        $response->assertSee(url("/attendance/{$attendance->id}"));

        // 旧URLから管理者用勤怠詳細画面へリダイレクトされることを確認する
        $redirectResponse = $this->get("/attendance/{$attendance->id}");

        $redirectResponse->assertRedirect(
            route('admin.attendance.detail', ['id' => $attendance->id])
        );

        // 管理者用勤怠詳細画面が正常に表示されることを確認する
        $detailResponse = $this->get("/admin/attendance/{$attendance->id}");

        $detailResponse->assertOk();
        $detailResponse->assertViewIs('user.user-detail');
        $detailResponse->assertViewHas('data', function ($data) use ($attendance) {
            return $data['id'] === $attendance->id;
        });
    }

    /**
     * テスト用の勤怠データを作成する
     */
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
            'comment' => null,
        ]);
    }
}
