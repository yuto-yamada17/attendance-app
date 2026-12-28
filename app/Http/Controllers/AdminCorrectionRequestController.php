<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class AdminCorrectionRequestController extends Controller
{
    /**
     * 管理者用の勤怠修正申請一覧画面を表示する
     *
     * @param Request $request HTTPリクエスト
     * @return View 勤怠修正申請一覧画面
     */
    public function index(Request $request): View
    {
        abort_unless($request->user()->role === 'admin', 403);

        $applications = AttendanceRequest::with([
            'attendance.user',
        ])
            ->whereHas('attendance.user', function ($query) {
                $query->where('role', 'user');
            })
            ->latest()
            ->get();

        return view('admin.admin-application-list', compact('applications'));
    }

    /**
     * 指定された勤怠修正申請の詳細画面を表示する
     *
     * @param Request $request HTTPリクエスト
     * @param int $id 勤怠修正申請ID
     * @return View 勤怠修正申請詳細画面
     */
    public function show(Request $request, int $id): View
    {
        abort_unless($request->user()->role === 'admin', 403);

        $application = AttendanceRequest::with([
            'attendance.user',
            'breaktimes',
        ])->findOrFail($id);

        abort_unless($application->attendance->user->role === 'user', 403);

        $user = $application->attendance->user;

        return view('admin.admin-application-detail', compact(
            'application',
            'user'
        ));
    }

    /**
     * 勤怠修正申請を承認し、勤怠情報と休憩情報に反映する
     *
     * @param Request $request HTTPリクエスト
     * @param int $id 勤怠修正申請ID
     * @return RedirectResponse 承認申請一覧画面へのリダイレクト
     */
    public function approve(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->role === 'admin', 403);

        DB::transaction(function () use ($request, $id) {
            $application = AttendanceRequest::with([
                'attendance.user',
                'breaktimes',
            ])->findOrFail($id);

            abort_unless($application->attendance->user->role === 'user', 403);

            if ($application->status !== 0) {
                abort(403);
            }

            $attendance = $application->attendance;

            $attendance->update([
                'clock_in' => $application->clock_in,
                'clock_out' => $application->clock_out,
            ]);

            $attendance->breaktimes()->delete();

            $application->breaktimes->each(function ($breaktime) use ($attendance) {
                $attendance->breaktimes()->create([
                    'break_start' => $breaktime->break_start,
                    'break_end' => $breaktime->break_end,
                ]);
            });

            $application->update([
                'status' => 1,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);
        });

        return redirect('/stamp_correction_request/list');
    }
}
