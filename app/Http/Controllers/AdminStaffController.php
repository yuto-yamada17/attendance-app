<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Services\AdminAttendanceService;
use Illuminate\Contracts\View\View;

class AdminStaffController extends Controller
{
    /**
     * 管理者用のスタッフ一覧画面を表示する
     *
     * @param Request $request HTTPリクエスト
     * @return View スタッフ一覧画面
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        abort_unless($user->role === 'admin', 403);

        $users = User::where('role', 'user')
            ->orderby('id')
            ->get();

        return view('admin.staff-list', compact('users'));
    }

    /**
     * 指定されたスタッフの月次勤怠一覧画面を表示する
     *
     * @param Request $request HTTPリクエスト
     * @param int $id スタッフのユーザーID
     * @param AdminAttendanceService $service 月次勤怠情報を取得するサービス
     * @return View スタッフ別月次勤怠一覧画面
     */
    public function show(
        Request $request,
        int $id,
        AdminAttendanceService $service
    ): View {
        abort_unless($request->user()?->role === 'admin', 403);

        $user = User::where(
            'role',
            'user'
        )->findOrFail($id);

        $data = $service->getMonthlyAttendance(
            $user,
            $request->query('date')
        );

        return view('admin.staff-attendance-list', array_merge(
            compact('user'),
            $data
        ));
    }
}
