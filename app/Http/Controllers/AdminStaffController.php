<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Services\AdminAttendanceService;

class AdminStaffController extends Controller
{
    //スタッフ一覧の表示
    public function index(Request $request)
    {
        $user = $request->user();

        abort_unless($user->role === 'admin', 403);

        $users = User::where('role', 'user')
            ->orderby('id')
            ->get();

        return view('admin.staff-list', compact('users'));
    }

    //スタッフ別月次勤怠一覧を表示
    public function show(
        Request $request,
        int $id,
        AdminAttendanceService $service
    ) {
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
