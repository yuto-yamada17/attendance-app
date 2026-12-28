<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;

class AdminAttendanceService
{
    /**
     * 指定日の全スタッフの勤怠情報と勤務時間を取得する
     *
     * @param string|null $targetDate 取得対象の日付（Y-m-d形式、省略時は当日）
     * @return array 日付、前日・翌日、スタッフ一覧、勤怠記録を含む配列
     */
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

        $now = now();
        $dateString = $date->toDateString();
        $isToday = $date->isToday();

        $attendanceRecords = $attendanceRecords->map(function ($attendance) use (
            $now,
            $dateString,
            $isToday
        ) {
            $breakSeconds = $attendance->breaktimes->sum(function ($breaktime) use (
                $now,
                $dateString,
                $isToday
            ) {
                if (!$breaktime->break_start) {
                    return 0;
                }

                $breakStart = Carbon::parse(
                    $dateString . ' ' . $breaktime->break_start
                );

                $breakEnd = $breaktime->break_end
                    ? Carbon::parse($dateString . ' ' . $breaktime->break_end)
                    : ($isToday ? $now : null);

                return $breakEnd
                    ? max(0, $breakEnd->timestamp - $breakStart->timestamp)
                    : 0;
            });

            $attendance->total_break_time = $this->formatTime($breakSeconds);

            $workSeconds = 0;

            if ($attendance->clock_in) {
                $clockIn = Carbon::parse(
                    $dateString . ' ' . $attendance->clock_in
                );

                $clockOut = $attendance->clock_out
                    ? Carbon::parse($dateString . ' ' . $attendance->clock_out)
                    : ($isToday ? $now : null);

                if ($clockOut) {
                    $workSeconds = max(
                        0,
                        $clockOut->timestamp - $clockIn->timestamp - $breakSeconds
                    );
                }
            }

            $attendance->total_time = $this->formatTime($workSeconds);

            return $attendance;
        });

        return compact(
            'date',
            'previousDay',
            'nextDay',
            'users',
            'attendanceRecords'
        );
    }

    /**
     * 秒数を時間と分の形式に変換する
     *
     * @param int $seconds 秒数
     * @return string 時間と分を表す文字列（H:MM形式）
     */
    private function formatTime(int $seconds): string
    {
        return sprintf(
            '%d:%02d',
            intdiv($seconds, 3600),
            intdiv($seconds % 3600, 60)
        );
    }

    /**
     * 指定スタッフの月次勤怠情報と勤務時間を取得する
     *
     * @param User $staff 対象スタッフ
     * @param string|null $targetMonth 取得対象の年月（Y-m形式、省略時は当月）
     * @return array 対象年月、前月・翌月、月次勤怠記録を含む配列
     */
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

        $today = today()->toDateString();
        $now = now();

        $attendances = $attendances->map(function ($attendance) use ($today, $now) {
            $date = Carbon::parse($attendance->date)->toDateString();

            $breakSeconds = $attendance->breaktimes->sum(function ($breaktime) use (
                $date,
                $today,
                $now
            ) {
                if (!$breaktime->break_start) {
                    return 0;
                }

                $start = Carbon::parse("$date {$breaktime->break_start}");

                $end = $breaktime->break_end
                    ? Carbon::parse("$date {$breaktime->break_end}")
                    : ($date === $today ? $now : null);

                return $end
                    ? max(0, $end->timestamp - $start->timestamp)
                    : 0;
            });

            $workSeconds = 0;

            if ($attendance->clock_in) {
                $start = Carbon::parse("$date {$attendance->clock_in}");

                $end = $attendance->clock_out
                    ? Carbon::parse("$date {$attendance->clock_out}")
                    : ($date === $today ? $now : null);

                if ($end) {
                    $workSeconds = max(
                        0,
                        $end->timestamp - $start->timestamp - $breakSeconds
                    );
                }
            }

            $attendance->total_break_time = $this->formatTime($breakSeconds);
            $attendance->total_time = $this->formatTime($workSeconds);

            return $attendance;
        });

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
