<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Services\AdminAttendanceService;
use App\Models\Attendance;
use Illuminate\Contracts\View\View;

class AdminAttendanceController extends Controller
{
    /**
     * 管理者用の日次勤怠一覧画面を表示する
     *
     * @param Request $request HTTPリクエスト
     * @param AdminAttendanceService $service 勤怠情報を取得するサービス
     * @return View 管理者用の日次勤怠一覧画面
     */
    public function index(Request $request, AdminAttendanceService $service): View
    {
        // 管理者権限を確認
        abort_unless($request->user()->role === 'admin', 403);

        // 勤怠一覧を取得
        $attendances = $service->getAttendanceList($request->query('date'));

        return view('admin.admin-attendance-list', $attendances);
    }

    /**
     * 指定された勤怠情報の詳細画面を表示する
     *
     * @param Request $request HTTPリクエスト
     * @param int $id 勤怠ID
     * @return View 勤怠詳細画面
     */
    public function show(Request $request, int $id): View
    {
        abort_unless($request->user()?->role === 'admin', 403);

        // 勤怠情報・スタッフ情報・休憩情報・修正申請を取得
        $attendance = Attendance::with([
            'user',
            'breaktimes',
            'attendanceRequests' => function ($query) {
                $query->where('status', 0);
            }
        ])->findOrFail($id);

        // 日付を整形
        $date = Carbon::parse($attendance->date);

        // 休憩情報を整形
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

        // Bladeに渡すデータ
        $data = [
            'id' => $attendance->id,
            'year' => $date->format('Y年'),
            'date' => $date->format('m月d日'),
            'clock_in' => $attendance->clock_in
                ? Carbon::parse($attendance->clock_in)->format('H:i')
                : '',
            'clock_out' => $attendance->clock_out
                ? Carbon::parse($attendance->clock_out)->format('H:i')
                : '',
            'breaks' => $breaks,
            'comment' => $attendance->comment ?? '',
            'application' => null,
        ];

        return view('user.user-detail', [
            'user' => $attendance->user,
            'data' => $data,
        ]);
    }
}
