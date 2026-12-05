<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Breaktime;
use Illuminate\Database\Seeder;

class BreaktimeSeeder extends Seeder
{
    public function run(): void
    {
        // 勤怠データを取得
        $attendances = Attendance::all();

        foreach ($attendances as $attendance) {
            // 休憩データを作成
            Breaktime::updateOrCreate(
                [
                    'attendance_id' => $attendance->id,
                    'attendance_request_id' => null,
                    'break_start' => '12:00:00',
                ],
                [
                    'break_end' => '13:00:00',
                ]
            );
        }
    }
}
