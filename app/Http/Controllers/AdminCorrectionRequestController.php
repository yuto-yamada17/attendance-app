<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminCorrectionRequestController extends Controller
{
    // 修正申請一覧
    public function index(Request $request)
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

    // 修正申請詳細
    public function show(Request $request, $id)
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

    // 修正申請の承認
    public function approve(Request $request, $id)
    {
        abort_unless($request->user()->role === 'admin', 403);

        DB::transaction(function () use ($request, $id) {
            $application = AttendanceRequest::with([
                'attendance',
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

            foreach ($application->breaktimes as $breaktime) {
                $attendance->breaktimes()->create([
                    'break_start' => $breaktime->break_start,
                    'break_end' => $breaktime->break_end,
                ]);
            }

            $application->update([
                'status' => 1,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);
        });

        return redirect('/stamp_correction_request/list');
    }
}
