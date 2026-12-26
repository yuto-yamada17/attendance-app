<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Breaktime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceBreakTest extends TestCase
{
    use RefreshDatabase;

    // 休憩入ボタンが表示される
    public function test_break_button_is_displayed(): void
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

        $response = $this->actingAs($user)->get('/attendance');

        $response->assertOk();
        $response->assertSee('休憩入');
    }

    // 1日に複数回休憩できる
    public function test_user_can_take_multiple_breaks_in_one_day(): void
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

        $this->travelTo(now()->setTime(12, 0));

        $this->actingAs($user)->post('/attendance', [
            'action' => 'break_in',
        ]);

        $this->travelTo(now()->setTime(13, 0));

        $this->post('/attendance', [
            'action' => 'break_out',
        ]);

        $this->travelTo(now()->setTime(15, 0));

        $this->post('/attendance', [
            'action' => 'break_in',
        ]);

        $this->travelTo(now()->setTime(15, 30));

        $this->post('/attendance', [
            'action' => 'break_out',
        ]);

        $this->assertDatabaseHas('breaktimes', [
            'attendance_id' => $attendance->id,
            'break_start' => '12:00:00',
            'break_end' => '13:00:00',
        ]);

        $this->assertDatabaseHas('breaktimes', [
            'attendance_id' => $attendance->id,
            'break_start' => '15:00:00',
            'break_end' => '15:30:00',
        ]);

        $this->assertDatabaseCount('breaktimes', 2);
    }

    // 休憩戻ボタンが表示される
    public function test_break_out_button_is_displayed(): void
    {
        $this->withoutVite();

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

        $response = $this->actingAs($user)->get('/attendance');

        $response->assertOk();
        $response->assertSee('休憩戻');
    }

    // 1日に複数回休憩終了ができる
    public function test_user_can_end_multiple_breaks_in_one_day(): void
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

        $firstBreak = Breaktime::create([
            'attendance_id' => $attendance->id,
            'break_start' => '12:00:00',
            'break_end' => null,
        ]);

        $this->travelTo(now()->setTime(13, 0));

        $this->actingAs($user)->post('/attendance', [
            'action' => 'break_out',
        ]);

        $secondBreak = Breaktime::create([
            'attendance_id' => $attendance->id,
            'break_start' => '15:00:00',
            'break_end' => null,
        ]);

        $this->travelTo(now()->setTime(15, 30));

        $this->post('/attendance', [
            'action' => 'break_out',
        ]);

        $this->assertDatabaseHas('breaktimes', [
            'id' => $firstBreak->id,
            'break_end' => '13:00:00',
        ]);

        $this->assertDatabaseHas('breaktimes', [
            'id' => $secondBreak->id,
            'break_end' => '15:30:00',
        ]);
    }

    // 休憩時間が勤怠一覧画面に表示される
    public function test_break_time_is_displayed_in_attendance_list(): void
    {
        $this->withoutVite();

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
            'break_end' => '13:00:00',
        ]);

        $response = $this->actingAs($user)->get('/attendance/list');

        $response->assertOk();
        $response->assertSee('1:00');
    }
}
