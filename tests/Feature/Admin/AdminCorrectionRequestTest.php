<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCorrectionRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * すべての承認待ち修正申請が表示されることを確認
     */
    public function test_all_pending_correction_requests_are_displayed(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $user1 = User::factory()->create([
            'role' => 'user',
            'name' => '申請ユーザー1',
        ]);

        $user2 = User::factory()->create([
            'role' => 'user',
            'name' => '申請ユーザー2',
        ]);

        $user3 = User::factory()->create([
            'role' => 'user',
            'name' => '承認済みユーザー',
        ]);

        $attendance1 = $this->createAttendance($user1);
        $attendance2 = $this->createAttendance($user2);
        $attendance3 = $this->createAttendance($user3);

        $pending1 = $this->createCorrectionRequest(
            $attendance1,
            '09:30',
            '18:30',
            '出勤時間の修正',
            0
        );

        $pending2 = $this->createCorrectionRequest(
            $attendance2,
            '10:00',
            '19:00',
            '退勤時間の修正',
            0
        );

        $this->createCorrectionRequest(
            $attendance3,
            '09:30',
            '18:30',
            '承認済みの申請',
            1,
            $admin->id
        );

        $response = $this->actingAs($admin)
            ->get('/stamp_correction_request/list');

        $response->assertOk();
        $response->assertViewIs('admin.admin-application-list');

        // 承認待ちタブに申請ユーザーが表示されることを確認
        $response->assertSee('id="content1"', false);
        $response->assertSee('申請ユーザー1');
        $response->assertSee('申請ユーザー2');

        // 承認済みタブが表示されることを確認
        $response->assertSee('id="content2"', false);
        $response->assertSee('承認済みユーザー');

        // 承認待ち申請が取得されていることを確認
        $response->assertViewHas('applications', function ($applications) use ($pending1, $pending2) {
            return $applications->contains('id', $pending1->id)
                && $applications->contains('id', $pending2->id);
        });
    }

    /**
     * すべての承認済み修正申請が表示されることを確認
     */
    public function test_all_approved_correction_requests_are_displayed(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $user1 = User::factory()->create([
            'role' => 'user',
            'name' => '承認済みユーザー1',
        ]);

        $user2 = User::factory()->create([
            'role' => 'user',
            'name' => '承認済みユーザー2',
        ]);

        $user3 = User::factory()->create([
            'role' => 'user',
            'name' => '承認待ちユーザー',
        ]);

        $attendance1 = $this->createAttendance($user1);
        $attendance2 = $this->createAttendance($user2);
        $attendance3 = $this->createAttendance($user3);

        $approved1 = $this->createCorrectionRequest(
            $attendance1,
            '09:30',
            '18:30',
            '承認済みの申請1',
            1,
            $admin->id
        );

        $approved2 = $this->createCorrectionRequest(
            $attendance2,
            '10:00',
            '19:00',
            '承認済みの申請2',
            1,
            $admin->id
        );

        $this->createCorrectionRequest(
            $attendance3,
            '09:30',
            '18:30',
            '承認待ちの申請',
            0
        );

        $response = $this->actingAs($admin)
            ->get('/stamp_correction_request/list');

        $response->assertOk();
        $response->assertViewIs('admin.admin-application-list');

        // 承認待ちタブに承認待ちユーザーが表示されることを確認
        $response->assertSee('id="content1"', false);
        $response->assertSee('承認待ちユーザー');

        // 承認済みタブに承認済みユーザーが表示されることを確認
        $response->assertSee('id="content2"', false);
        $response->assertSee('承認済みユーザー1');
        $response->assertSee('承認済みユーザー2');
        $response->assertSee('承認済み');

        // 承認済み申請が取得されていることを確認
        $response->assertViewHas('applications', function ($applications) use ($approved1, $approved2) {
            return $applications->contains('id', $approved1->id)
                && $applications->contains('id', $approved2->id);
        });
    }

    /**
     * 修正申請の詳細内容が正しく表示されることを確認
     */
    public function test_correction_request_details_are_displayed_correctly(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $user = User::factory()->create([
            'role' => 'user',
            'name' => '申請ユーザー',
        ]);

        $attendance = $this->createAttendance($user);

        $application = $this->createCorrectionRequest(
            $attendance,
            '09:30',
            '18:30',
            '勤務時間を修正してください',
            0
        );

        $application->breaktimes()->create([
            'break_start' => '12:00',
            'break_end' => '13:00',
        ]);

        $response = $this->actingAs($admin)
            ->get("/stamp_correction_request/approve/{$application->id}");

        $response->assertOk();
        $response->assertViewIs('admin.admin-application-detail');

        $response->assertSee('申請ユーザー');
        $response->assertSee('2026年');
        $response->assertSee('12月15日');
        $response->assertSee('09:30');
        $response->assertSee('18:30');
        $response->assertSee('12:00');
        $response->assertSee('13:00');
        $response->assertSee('勤務時間を修正してください');

        $response->assertSee('承認');
    }

    /**
     * 修正申請を承認すると勤怠情報と休憩情報が更新されることを確認
     */
    public function test_approving_correction_request_updates_attendance_and_breaktimes(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $user = User::factory()->create([
            'role' => 'user',
        ]);

        $attendance = $this->createAttendance($user);

        $oldBreaktime = $attendance->breaktimes()->create([
            'break_start' => '12:00',
            'break_end' => '13:00',
        ]);

        $application = $this->createCorrectionRequest(
            $attendance,
            '09:30',
            '18:30',
            '勤務時間を修正してください',
            0
        );

        $application->breaktimes()->create([
            'break_start' => '12:30',
            'break_end' => '13:30',
        ]);

        $response = $this->actingAs($admin)
            ->post("/stamp_correction_request/approve/{$application->id}");

        $response->assertRedirect('/stamp_correction_request/list');

        // 勤怠情報が申請内容に更新されていることを確認
        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'clock_in' => '09:30',
            'clock_out' => '18:30',
        ]);

        // 古い休憩情報が削除されていることを確認
        $this->assertDatabaseMissing('breaktimes', [
            'id' => $oldBreaktime->id,
        ]);

        // 新しい休憩情報が保存されていることを確認
        $this->assertDatabaseHas('breaktimes', [
            'attendance_id' => $attendance->id,
            'break_start' => '12:30',
            'break_end' => '13:30',
        ]);

        // 修正申請が承認済みになっていることを確認
        $this->assertDatabaseHas('attendance_requests', [
            'id' => $application->id,
            'status' => 1,
            'approved_by' => $admin->id,
        ]);

        $application->refresh();

        $this->assertNotNull($application->approved_at);
    }

    /**
     * テスト用の勤怠データを作成
     */
    private function createAttendance(User $user): Attendance
    {
        return Attendance::create([
            'user_id' => $user->id,
            'date' => '2026-12-15',
            'clock_in' => '09:00',
            'clock_out' => '18:00',
        ]);
    }

    /**
     * テスト用の修正申請データを作成
     */
    private function createCorrectionRequest(
        Attendance $attendance,
        string $clockIn,
        string $clockOut,
        string $comment,
        int $status,
        ?int $approvedBy = null
    ): AttendanceRequest {
        return AttendanceRequest::create([
            'attendance_id' => $attendance->id,
            'clock_in' => $clockIn,
            'clock_out' => $clockOut,
            'comment' => $comment,
            'status' => $status,
            'approved_by' => $approvedBy,
            'approved_at' => $approvedBy ? now() : null,
        ]);
    }
}
