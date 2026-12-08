<?php

namespace App\Services;

use App\Models\User;
use App\Models\Attendance;
use Carbon\Carbon;

class AdminAttendanceService
{
    // 管理者の勤怠一覧に必要なデータを取得
    public function getAttendanceList(?string $targetDate = null): array
    {
        // 表示対象の日付
        $date = Carbon::parse($targetDate ?? today()->toDateString());

        // 前日・翌日
        $previousDay = $date->copy()->subDay()->format('Y-m-d');
        $nextDay = $date->copy()->addDay()->format('Y-m-d');

        // 一般ユーザー一覧
        $users = User::where('role', 'user')->get();

        // 対象日の勤怠記録
        $attendanceRecords = Attendance::whereDate(
            'date',
            $date->toDateString()
        )->get();

        return compact(
            'date',
            'previousDay',
            'nextDay',
            'users',
            'attendanceRecords'
        );
    }
}
