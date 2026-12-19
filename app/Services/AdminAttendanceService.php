<?php

namespace App\Services;

use App\Models\User;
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

        // 一般ユーザーと対象日の勤怠・休憩情報を取得
        $users = User::where('role', 'user')
            ->with([
                'attendances' => function ($query) use ($date) {
                    $query->whereDate('date', $date->toDateString())
                        ->with('breaktimes');
                }
            ])
            ->get();

        // 勤怠記録をまとめる
        $attendanceRecords = $users->flatMap(function ($user) {
            return $user->attendances;
        });

        // 休憩合計時間と労働時間を計算
        foreach ($attendanceRecords as $attendance) {
            $breakSeconds = 0;

            foreach ($attendance->breaktimes as $breaktime) {
                if (!$breaktime->break_start) {
                    continue;
                }

                $breakStart = Carbon::parse(
                    $date->toDateString() . ' ' . $breaktime->break_start
                );

                $breakEnd = $breaktime->break_end
                    ? Carbon::parse($date->toDateString() . ' ' . $breaktime->break_end)
                    : ($date->isToday() ? now() : null);

                if ($breakEnd) {
                    $breakSeconds += max(
                        0,
                        $breakEnd->timestamp - $breakStart->timestamp
                    );
                }
            }

            $attendance->total_break_time = $this->formatTime($breakSeconds);

            $workSeconds = 0;

            if ($attendance->clock_in) {
                $clockIn = Carbon::parse(
                    $date->toDateString() . ' ' . $attendance->clock_in
                );

                $clockOut = $attendance->clock_out
                    ? Carbon::parse($date->toDateString() . ' ' . $attendance->clock_out)
                    : ($date->isToday() ? now() : null);

                if ($clockOut) {
                    $workSeconds = max(
                        0,
                        $clockOut->timestamp - $clockIn->timestamp - $breakSeconds
                    );
                }
            }

            $attendance->total_time = $this->formatTime($workSeconds);
        }

        return compact(
            'date',
            'previousDay',
            'nextDay',
            'users',
            'attendanceRecords'
        );
    }

    // 秒数を時間・分に変換
    private function formatTime(int $seconds): string
    {
        return sprintf(
            '%d:%02d',
            intdiv($seconds, 3600),
            intdiv($seconds % 3600, 60)
        );
    }
}
