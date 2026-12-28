<?php

namespace App\Services;

use App\Models\Attendance;
use Carbon\Carbon;

class AttendanceService
{
    /**
     * 指定月の勤怠情報を取得し、画面表示用に整形する
     *
     * @param int $userId 対象ユーザーのID
     * @param Carbon $date 対象年月
     * @return array 勤怠日、出退勤時刻、休憩時間、勤務時間を含む配列
     */
    public function getAttendanceList(int $userId, Carbon $date): array
    {
        // 対象月の勤怠情報を取得
        $attendances = Attendance::with('breaktimes')
            ->where('user_id', $userId)
            ->whereBetween('date', [
                $date->copy()->startOfMonth()->toDateString(),
                $date->copy()->endOfMonth()->toDateString(),
            ])
            ->orderBy('date')
            ->get();

        // Blade表示用にデータを整形
        return $attendances->map(function ($attendance) {
            // 休憩時間の合計（分）
            $totalBreakMinutes = $attendance->breaktimes
                ->filter(function ($breaktime) {
                    return $breaktime->break_start && $breaktime->break_end;
                })
                ->sum(function ($breaktime) {
                    $start = Carbon::parse($breaktime->break_start);
                    $end = Carbon::parse($breaktime->break_end);

                    return max(0, $end->diffInMinutes($start));
                });

            // 勤務時間の合計（分）
            $totalWorkMinutes = null;

            if ($attendance->clock_in && $attendance->clock_out) {
                $start = Carbon::parse($attendance->clock_in);
                $end = Carbon::parse($attendance->clock_out);

                $totalWorkMinutes = max(
                    0,
                    $end->diffInMinutes($start) - $totalBreakMinutes
                );
            }

            return [
                'id' => $attendance->id,
                'date' => Carbon::parse($attendance->date)->format('m/d'),
                'clock_in' => $attendance->clock_in
                    ? Carbon::parse($attendance->clock_in)->format('H:i')
                    : '',
                'clock_out' => $attendance->clock_out
                    ? Carbon::parse($attendance->clock_out)->format('H:i')
                    : '',
                'total_break_time' => $totalBreakMinutes > 0
                    ? $this->formatMinutes($totalBreakMinutes)
                    : null,
                'total_time' => $totalWorkMinutes !== null
                    ? $this->formatMinutes($totalWorkMinutes)
                    : null,
            ];
        })->toArray();
    }

    /**
     * 分数を時と分の形式に変換する
     *
     * @param int $minutes 分数
     * @return string 時間と分を表す文字列（HH:MM形式）
     */
    private function formatMinutes(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    /**
     * 指定された勤怠情報と休憩情報を取得し、詳細画面表示用に整形する
     *
     * @param int $userId 対象ユーザーのID
     * @param int $attendanceId 対象の勤怠ID
     * @return array|null 勤怠詳細情報を含む配列。勤怠情報が存在しない場合はnull
     */
    public function getAttendanceDetail(int $userId, int $attendanceId): ?array
    {
        // 勤怠情報と休憩情報を取得
        $attendance = Attendance::with('breaktimes')
            ->with(['attendanceRequests' => function ($query) {
                $query->where('status', 0);
            }])
            ->where('user_id', $userId)
            ->where('id', $attendanceId)
            ->first();

        // 勤怠情報が存在しない場合
        if (!$attendance) {
            return null;
        }

        // 休憩情報を表示用に整形
        $breaks = $attendance->breaktimes->map(function ($breaktime) {
            return [
                'break_in' => $breaktime->break_start
                    ? Carbon::parse($breaktime->break_start)->format('H:i')
                    : '',
                'break_out' => $breaktime->break_end
                    ? Carbon::parse($breaktime->break_end)->format('H:i')
                    : '',
            ];
        })->toArray();

        return [
            'id' => $attendance->id,
            'year' => Carbon::parse($attendance->date)->format('Y年'),
            'date' => Carbon::parse($attendance->date)->format('m月d日'),
            'clock_in' => $attendance->clock_in
                ? Carbon::parse($attendance->clock_in)->format('H:i')
                : '',
            'clock_out' => $attendance->clock_out
                ? Carbon::parse($attendance->clock_out)->format('H:i')
                : '',
            'breaks' => $breaks,
            'comment' => $attendance->comment ?? '',
            'application' => $attendance->attendanceRequests->first(),
        ];
    }
}
