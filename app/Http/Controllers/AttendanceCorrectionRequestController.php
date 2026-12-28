<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAttendanceCorrectionRequest;
use App\Models\Attendance;
use App\Models\AttendanceRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;
use App\Http\Controllers\AdminCorrectionRequestController;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class AttendanceCorrectionRequestController extends Controller
{
    /**
     * 一般ユーザーの勤怠修正申請、または管理者による勤怠情報の直接修正を行う
     *
     * @param StoreAttendanceCorrectionRequest $request 勤怠修正申請の入力リクエスト
     * @param int $id 修正対象の勤怠ID
     * @return RedirectResponse 勤怠詳細画面へのリダイレクト
     */
    public function store(StoreAttendanceCorrectionRequest $request, int $id): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        // 管理者の場合は直接修正
        if ($user->role === 'admin') {

            DB::transaction(function () use ($id, $validated) {

                // 対象の勤怠情報をロックして取得
                $attendance = Attendance::with('breaktimes')
                    ->lockForUpdate()
                    ->findOrFail($id);

                // 勤怠情報を直接更新
                $attendance->update([
                    'clock_in' => $validated['new_clock_in'],
                    'clock_out' => $validated['new_clock_out'],
                    'comment' => $validated['comment'],
                ]);

                // 既存の休憩情報を削除
                $attendance->breaktimes()->delete();

                // 新しい休憩情報を保存
                collect($validated['new_break_in'] ?? [])
                    ->map(function ($breakIn, $index) use ($validated) {
                        return [
                            'break_start' => $breakIn,
                            'break_end' => $validated['new_break_out'][$index] ?? null,
                        ];
                    })
                    ->filter(function ($break) {
                        return $break['break_start'] || $break['break_end'];
                    })
                    ->each(function ($break) use ($attendance) {
                        $attendance->breaktimes()->create($break);
                    });
            });

            return redirect()->route('admin.attendance.detail', [
                'id' => $id,
            ]);
        }

        // 一般ユーザー以外のアクセスを禁止
        abort_unless($user->role === 'user', 403);

        // 自分の勤怠情報を取得
        $attendance = Attendance::where('user_id', $user->id)
            ->where('id', $id)
            ->firstOrFail();

        DB::transaction(function () use ($attendance, $validated) {

            // 勤怠情報をロックして取得
            $attendance = Attendance::where('id', $attendance->id)
                ->lockForUpdate()
                ->firstOrFail();

            // 承認待ち申請がある場合は拒否
            if ($attendance->attendanceRequests()->where('status', 0)->exists()) {
                throw ValidationException::withMessages([
                    'application' => '承認待ちのため修正できません。',
                ]);
            }

            // 修正申請を保存
            $application = $attendance->attendanceRequests()->create([
                'clock_in' => $validated['new_clock_in'],
                'clock_out' => $validated['new_clock_out'],
                'comment' => $validated['comment'],
                'status' => 0,
            ]);

            // 申請用の休憩情報を保存
            collect($validated['new_break_in'] ?? [])
                ->map(function ($breakIn, $index) use ($validated) {
                    return [
                        'break_start' => $breakIn,
                        'break_end' => $validated['new_break_out'][$index] ?? null,
                    ];
                })
                ->filter(function ($break) {
                    return $break['break_start'] || $break['break_end'];
                })
                ->each(function ($break) use ($application) {
                    $application->breaktimes()->create($break);
                });
        });

        return redirect()->route('attendance.detail', [
            'id' => $attendance->id,
        ]);
    }

    /**
     * ログインユーザーの勤怠修正申請一覧画面を表示する
     *
     * @param Request $request HTTPリクエスト
     * @return View 勤怠修正申請一覧画面
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        // 管理者の場合は管理者用Controllerに処理を引き継ぐ
        if ($user->role === 'admin') {
            return app(AdminCorrectionRequestController::class)->index($request);
        }

        // 一般ユーザー以外のアクセスを禁止
        abort_unless($user->role === 'user', 403);

        // ログインユーザーの申請情報を取得
        $applications = AttendanceRequest::with('attendance')
            ->whereHas('attendance', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->orderByDesc('created_at')
            ->get();

        // Blade表示用のデータに整形
        $formattedApplications = $applications->map(function ($application) {
            return [
                'id' => $application->id,
                'approval_status' => $application->status === 0
                    ? '承認待ち'
                    : '承認済み',
                'date' => Carbon::parse($application->attendance->date)->format('Y/m/d'),
                'comment' => $application->comment,
                'application_date' => $application->created_at->format('Y/m/d'),
            ];
        });

        return view('user.user-application-list', [
            'user' => $user,
            'formattedApplications' => $formattedApplications,
        ]);
    }

    /**
     * 指定された勤怠修正申請の詳細画面を表示する
     *
     * @param Request $request HTTPリクエスト
     * @param int $id 勤怠修正申請ID
     * @return View 勤怠修正申請の詳細画面
     */
    public function show(Request $request, int $id): View
    {
        $user = $request->user();

        // 一般ユーザー以外のアクセスを禁止
        abort_unless($user->role === 'user', 403);

        // ログインユーザー本人の申請情報を取得
        $application = AttendanceRequest::with([
            'attendance.breaktimes',
            'breaktimes',
        ])
            ->whereHas('attendance', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->where('id', $id)
            ->firstOrFail();

        $attendance = $application->attendance;

        // 申請内容の休憩情報を表示用に整形
        $breaks = $application->breaktimes->map(function ($breaktime) {
            return [
                'break_in' => $breaktime->break_start
                    ? Carbon::parse($breaktime->break_start)->format('H:i')
                    : '',
                'break_out' => $breaktime->break_end
                    ? Carbon::parse($breaktime->break_end)->format('H:i')
                    : '',
            ];
        })->toArray();

        // 既存の勤怠詳細画面に渡すデータを作成
        $data = [
            'id' => $attendance->id,
            'year' => Carbon::parse($attendance->date)->format('Y年'),
            'date' => Carbon::parse($attendance->date)->format('m月d日'),
            'clock_in' => $application->clock_in
                ? Carbon::parse($application->clock_in)->format('H:i')
                : '',
            'clock_out' => $application->clock_out
                ? Carbon::parse($application->clock_out)->format('H:i')
                : '',
            'breaks' => $breaks,
            'comment' => $application->comment ?? '',
            'application' => $application,
        ];

        return view('user.user-detail', [
            'user' => $user,
            'data' => $data,
        ]);
    }
}
