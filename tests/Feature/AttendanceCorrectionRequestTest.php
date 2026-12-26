<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceCorrectionRequestTest extends TestCase
{
    use RefreshDatabase;

    // 出勤時間が退勤時間より後の場合、バリデーションエラーが表示されることを確認
    public function test_error_is_displayed_when_clock_in_is_after_clock_out(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $attendance = $this->createAttendance($user);

        $this->actingAs($user)
            ->post("/attendance/{$attendance->id}", [
                'new_clock_in' => '19:00',
                'new_clock_out' => '18:00',
                'new_break_in' => [],
                'new_break_out' => [],
                'comment' => '勤務時間の修正',
            ])
            ->assertSessionHasErrors('new_clock_out');
    }

    // 休憩開始時間が退勤時間より後の場合、バリデーションエラーが表示されることを確認
    public function test_error_is_displayed_when_break_start_is_after_clock_out(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $attendance = $this->createAttendance($user);

        $this->actingAs($user)
            ->post("/attendance/{$attendance->id}", [
                'new_clock_in' => '09:00',
                'new_clock_out' => '18:00',
                'new_break_in' => ['19:00'],
                'new_break_out' => ['17:00'],
                'comment' => '休憩時間の修正',
            ])
            ->assertSessionHasErrors('new_break_in.0');
    }

    // 休憩終了時間が退勤時間より後の場合、バリデーションエラーが表示されることを確認
    public function test_error_is_displayed_when_break_end_is_after_clock_out(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $attendance = $this->createAttendance($user);

        $this->actingAs($user)
            ->post("/attendance/{$attendance->id}", [
                'new_clock_in' => '09:00',
                'new_clock_out' => '18:00',
                'new_break_in' => ['12:00'],
                'new_break_out' => ['19:00'],
                'comment' => '休憩時間の修正',
            ])
            ->assertSessionHasErrors('new_break_out.0');
    }

    // 備考欄が未入力の場合、バリデーションエラーが表示されることを確認
    public function test_error_is_displayed_when_comment_is_empty(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $attendance = $this->createAttendance($user);

        $this->actingAs($user)
            ->post("/attendance/{$attendance->id}", [
                'new_clock_in' => '09:00',
                'new_clock_out' => '18:00',
                'new_break_in' => [],
                'new_break_out' => [],
                'comment' => '',
            ])
            ->assertSessionHasErrors('comment');
    }

    // 修正申請処理が実行され、申請内容と休憩情報が保存されることを確認
    public function test_user_can_submit_attendance_correction_request(): void
    {
        $this->withoutVite();

        $user = User::factory()->create(['role' => 'user']);
        $attendance = $this->createAttendance($user);

        $this->actingAs($user)
            ->post("/attendance/{$attendance->id}", [
                'new_clock_in' => '09:30',
                'new_clock_out' => '18:30',
                'new_break_in' => ['12:00'],
                'new_break_out' => ['13:00'],
                'comment' => '打刻時間を修正してください',
            ])
            ->assertRedirect(route('attendance.detail', $attendance->id));

        $this->assertDatabaseHas('attendance_requests', [
            'attendance_id' => $attendance->id,
            'clock_in' => '09:30',
            'clock_out' => '18:30',
            'comment' => '打刻時間を修正してください',
            'status' => 0,
        ]);

        $application = AttendanceRequest::where('attendance_id', $attendance->id)
            ->first();

        $this->assertNotNull($application);

        $this->assertDatabaseHas('breaktimes', [
            'attendance_request_id' => $application->id,
            'break_start' => '12:00',
            'break_end' => '13:00',
        ]);

        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'clock_in' => '09:00',
            'clock_out' => '18:00',
        ]);
    }

    // 承認待ち一覧にログインユーザー自身の修正申請のみが表示されることを確認
    public function test_user_can_view_own_pending_correction_requests_only(): void
    {
        $this->withoutVite();

        $user = User::factory()->create(['role' => 'user']);
        $otherUser = User::factory()->create(['role' => 'user']);

        $attendance = $this->createAttendance($user);
        $otherAttendance = $this->createAttendance($otherUser);

        $this->createAttendanceApplication(
            $attendance,
            '自分の修正申請1',
            0
        );

        $this->createAttendanceApplication(
            $attendance,
            '自分の修正申請2',
            0
        );

        $this->createAttendanceApplication(
            $otherAttendance,
            '他のユーザーの修正申請',
            0
        );

        $response = $this->actingAs($user)
            ->get('/stamp_correction_request/list');

        $response->assertOk();
        $response->assertViewIs('user.user-application-list');

        $response->assertSee('自分の修正申請1');
        $response->assertSee('自分の修正申請2');
        $response->assertDontSee('他のユーザーの修正申請');

        $response->assertViewHas('formattedApplications', function ($applications) {
            return $applications->count() === 2;
        });
    }

    // 承認済み一覧に管理者が承認した修正申請がすべて表示されることを確認
    public function test_admin_can_view_all_approved_correction_requests(): void
    {
        $this->withoutVite();

        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);

        $attendance1 = $this->createAttendance($user);

        $attendance2 = Attendance::create([
            'user_id' => $user->id,
            'date' => '2026-12-16',
            'clock_in' => '09:00',
            'clock_out' => '18:00',
        ]);

        $application1 = $this->createAttendanceApplication(
            $attendance1,
            '承認済みの修正申請1',
            0
        );

        $application2 = $this->createAttendanceApplication(
            $attendance2,
            '承認済みの修正申請2',
            0
        );

        $this->actingAs($admin)
            ->post("/stamp_correction_request/approve/{$application1->id}");

        $this->post("/stamp_correction_request/approve/{$application2->id}");

        $this->assertDatabaseHas('attendance_requests', [
            'id' => $application1->id,
            'status' => 1,
            'approved_by' => $admin->id,
        ]);

        $this->assertDatabaseHas('attendance_requests', [
            'id' => $application2->id,
            'status' => 1,
            'approved_by' => $admin->id,
        ]);

        $response = $this->get('/stamp_correction_request/list');

        $response->assertOk();
        $response->assertViewIs('admin.admin-application-list');

        $response->assertSee('承認済みの修正申請1');
        $response->assertSee('承認済みの修正申請2');

        $response->assertViewHas('applications', function ($applications) {
            return $applications->where('status', 1)->count() === 2;
        });
    }

    // 申請一覧の詳細リンクからユーザー・管理者それぞれの詳細画面へ遷移できることを確認
    public function test_user_and_admin_can_open_correction_request_detail_from_list(): void
    {
        $this->withoutVite();

        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);

        $attendance = $this->createAttendance($user);

        $application = $this->createAttendanceApplication(
            $attendance,
            '詳細画面の確認用申請',
            0
        );

        $userListResponse = $this->actingAs($user)
            ->get('/stamp_correction_request/list');

        $userListResponse->assertOk();
        $userListResponse->assertSee(
            "/application/{$application->id}",
            false
        );

        $userDetailResponse = $this->get(
            "/application/{$application->id}"
        );

        $userDetailResponse->assertOk();
        $userDetailResponse->assertViewIs('user.user-detail');

        $adminListResponse = $this->actingAs($admin)
            ->get('/stamp_correction_request/list');

        $adminListResponse->assertOk();
        $adminListResponse->assertSee(
            "/stamp_correction_request/approve/{$application->id}",
            false
        );

        $adminDetailResponse = $this->get(
            "/stamp_correction_request/approve/{$application->id}"
        );

        $adminDetailResponse->assertOk();
        $adminDetailResponse->assertViewIs('admin.admin-application-detail');

        $adminDetailResponse->assertViewHas('application', function ($data) use ($application) {
            return $data->id === $application->id;
        });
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

    private function createAttendanceApplication(
        Attendance $attendance,
        string $comment,
        int $status
    ): AttendanceRequest {
        return AttendanceRequest::create([
            'attendance_id' => $attendance->id,
            'clock_in' => '09:30',
            'clock_out' => '18:30',
            'comment' => $comment,
            'status' => $status,
        ]);
    }
}
