<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;

class AdminAttendanceService
{
    // 管理者の勤怠一覧を取得
    public function getAttendanceList(?string $targetDate = null): array
    {
        $date = Carbon::parse($targetDate ?? today()->toDateString());

        $previousDay = $date->copy()->subDay()->format('Y-m-d');
        $nextDay = $date->copy()->addDay()->format('Y-m-d');

        $users = User::where('role', 'user')
            ->with([
                'attendances' => function ($query) use ($date) {
                    $query->whereDate('date', $date->toDateString())
                        ->with('breaktimes');
                }
            ])
            ->get();

        $attendanceRecords = $users->flatMap(function ($user) {
            return $user->attendances;
        });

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
                    $breakSeconds += max(0, $breakEnd->timestamp - $breakStart->timestamp);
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

    // スタッフ別月次勤怠一覧を取得
    public function getMonthlyAttendance(User $staff, ?string $targetMonth = null): array
    {
        $month = Carbon::createFromFormat(
            'Y-m',
            $targetMonth ?? now()->format('Y-m')
        );

        $attendances = $staff->attendances()
            ->whereBetween('date', [
                $month->copy()->startOfMonth()->toDateString(),
                $month->copy()->endOfMonth()->toDateString(),
            ])
            ->with('breaktimes')
            ->orderBy('date')
            ->get();

        foreach ($attendances as $attendance) {
            $date = Carbon::parse($attendance->date)->toDateString();
            $breakSeconds = 0;

            foreach ($attendance->breaktimes as $breaktime) {
                if (!$breaktime->break_start) {
                    continue;
                }

                $start = Carbon::parse("$date {$breaktime->break_start}");

                $end = $breaktime->break_end
                    ? Carbon::parse("$date {$breaktime->break_end}")
                    : ($date === today()->toDateString() ? now() : null);

                if ($end) {
                    $breakSeconds += max(0, $end->timestamp - $start->timestamp);
                }
            }

            $workSeconds = 0;

            if ($attendance->clock_in) {
                $start = Carbon::parse("$date {$attendance->clock_in}");

                $end = $attendance->clock_out
                    ? Carbon::parse("$date {$attendance->clock_out}")
                    : ($date === today()->toDateString() ? now() : null);

                if ($end) {
                    $workSeconds = max(
                        0,
                        $end->timestamp - $start->timestamp - $breakSeconds
                    );
                }
            }

            $attendance->total_break_time = $this->formatTime($breakSeconds);
            $attendance->total_time = $this->formatTime($workSeconds);
        }

        $formattedAttendanceRecords = $attendances->map(function ($attendance) {
            return [
                'id' => $attendance->id,
                'date' => Carbon::parse($attendance->date)->format('m/d'),
                'clock_in' => $attendance->clock_in
                    ? Carbon::parse($attendance->clock_in)->format('H:i')
                    : '',
                'clock_out' => $attendance->clock_out
                    ? Carbon::parse($attendance->clock_out)->format('H:i')
                    : '',
                'total_break_time' => $attendance->total_break_time,
                'total_time' => $attendance->total_time,
            ];
        });

        return [
            'date' => $month,
            'previousMonth' => $month->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $month->copy()->addMonth()->format('Y-m'),
            'formattedAttendanceRecords' => $formattedAttendanceRecords,
        ];
    }
}
