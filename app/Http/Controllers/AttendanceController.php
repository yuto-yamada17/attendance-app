<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use App\Models\Attendance;
use App\Services\AttendanceService;

class AttendanceController extends Controller
{
    /**
     * 勤怠登録画面を表示する
     *
     * @param Request $request HTTPリクエスト
     * @return View 勤怠登録画面
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        // 一般ユーザー以外のアクセスを禁止
        abort_unless($user->role === 'user', 403);

        $now = now();

        // 当日の勤怠情報を取得
        $attendance = Attendance::where('user_id', $user->id)
            ->whereDate('date', $now->toDateString())
            ->with('breaktimes')
            ->first();

        // ステータスを判定
        if (!$attendance) {
            $status = '勤務外';
        } elseif ($attendance->clock_out) {
            $status = '退勤済';
        } elseif ($attendance->breaktimes->contains(function ($breaktime) {
            return !$breaktime->break_end;
        })) {
            $status = '休憩中';
        } else {
            $status = '出勤中';
        }

        $user->attendance_status = $status;

        return view('user.attendance-register', [
            'user' => $user,
            'formattedDate' => $now->format('Y年m月d日'),
            'formattedTime' => $now->format('H:i'),
        ]);
    }

    /**
     * 出勤・休憩・退勤の打刻処理を行う
     *
     * @param Request $request HTTPリクエスト
     * @return RedirectResponse 勤怠登録画面へのリダイレクト
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'action' => 'required|in:clock_in,break_in,break_out,clock_out',
        ]);

        $user = $request->user();

        // 一般ユーザー以外のアクセスを禁止
        abort_unless($user->role === 'user', 403);

        $now = now();

        // 当日の勤怠情報を取得
        $attendance = Attendance::where('user_id', $user->id)
            ->whereDate('date', $now->toDateString())
            ->first();

        // 未終了の休憩を取得
        $breaktime = $attendance
            ? $attendance->breaktimes()->whereNull('break_end')->latest('id')->first()
            : null;

        switch ($request->action) {
            case 'clock_in':
                if ($attendance) {
                    throw ValidationException::withMessages([
                        'action' => '出勤打刻は1日1回までです。',
                    ]);
                }

                Attendance::create([
                    'user_id' => $user->id,
                    'date' => $now->toDateString(),
                    'clock_in' => $now->format('H:i:s'),
                ]);
                break;

            case 'break_in':
                if (!$attendance || $attendance->clock_out || $breaktime) {
                    throw ValidationException::withMessages([
                        'action' => '現在は休憩開始できません。',
                    ]);
                }

                $attendance->breaktimes()->create([
                    'break_start' => $now->format('H:i:s'),
                ]);
                break;

            case 'break_out':
                if (!$attendance || $attendance->clock_out || !$breaktime) {
                    throw ValidationException::withMessages([
                        'action' => '現在は休憩終了できません。',
                    ]);
                }

                $breaktime->update([
                    'break_end' => $now->format('H:i:s'),
                ]);
                break;

            case 'clock_out':
                if (!$attendance || $attendance->clock_out || $breaktime) {
                    throw ValidationException::withMessages([
                        'action' => '現在は退勤できません。',
                    ]);
                }

                $attendance->update([
                    'clock_out' => $now->format('H:i:s'),
                ]);
                break;
        }

        return redirect()->route('attendance.index');
    }

    /**
     * ログインユーザーの月次勤怠一覧画面を表示する
     *
     * @param Request $request HTTPリクエスト
     * @param AttendanceService $service 勤怠情報を取得するサービス
     * @return View 月次勤怠一覧画面
     */
    public function list(
        Request $request,
        AttendanceService $service
    ): View {
        $user = $request->user();

        // 一般ユーザー以外のアクセスを禁止
        abort_unless($user->role === 'user', 403);

        // 年月パラメータのバリデーション
        $request->validate([
            'date' => 'nullable|date_format:Y-m',
        ]);

        // 表示対象の年月
        $date = \Carbon\Carbon::createFromFormat(
            'Y-m',
            $request->query('date', now()->format('Y-m'))
        )->startOfMonth();

        // 前月・翌月
        $previousMonth = $date->copy()->subMonth()->format('Y-m');
        $nextMonth = $date->copy()->addMonth()->format('Y-m');

        // 勤怠情報を取得
        $formattedAttendanceRecords = $service->getAttendanceList(
            $user->id,
            $date
        );

        return view('user.user-attendance-list', [
            'date' => $date,
            'previousMonth' => $previousMonth,
            'nextMonth' => $nextMonth,
            'formattedAttendanceRecords' => $formattedAttendanceRecords,
        ]);
    }

    /**
     * 指定された勤怠情報の詳細画面を表示する
     *
     * @param Request $request HTTPリクエスト
     * @param int $id 勤怠ID
     * @param AttendanceService $service 勤怠情報を取得するサービス
     * @return View|RedirectResponse 勤怠詳細画面または管理者用詳細画面へのリダイレクト
     */
    public function show(
        Request $request,
        int $id,
        AttendanceService $service
    ): View|RedirectResponse {
        $user = $request->user();

        // 管理者の場合
        if ($user->role === 'admin') {
            return redirect()->route('admin.attendance.detail', [
                'id' => $id,
            ]);
        }

        // 一般ユーザーの場合
        abort_unless($user->role === 'user', 403);

        $data = $service->getAttendanceDetail($user->id, $id);

        abort_if($data === null, 404);

        return view('user.user-detail', [
            'user' => $user,
            'data' => $data,
        ]);
    }
}
