<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use App\Services\AdminAttendanceService;
use Illuminate\Support\Facades\Auth;

// トップページ
Route::get('/', function () {
    return view('welcome');
});

// 管理者ログイン画面
Route::get('/admin/login', function () {
    session()->put('url.intended', route('admin.attendance.list'));

    return view('admin.admin-login');
})
    ->name('admin.login');

// 管理者ログイン処理
Route::post('/admin/login', [AuthenticatedSessionController::class, 'store'])
    ->middleware(['guest', 'throttle:login'])
    ->name('admin.login.store');

// 管理者ログアウト
Route::post('/admin/logout', function (Request $request) {
    Auth::guard('web')->logout();

    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/admin/login');
});

// 一般ユーザーの勤怠入力画面
Route::get('/attendance', function (Request $request) {
    $user = $request->user();

    if ($user->role !== 'user') {
        abort(403);
    }

    return view('user.attendance-register', [
        'user' => $user,
        'formattedDate' => now()->format('Y年m月d日'),
        'formattedTime' => now()->format('H:i'),
    ]);
})
    ->middleware('auth')
    ->name('attendance.index');

/// 管理者の勤怠一覧画面
Route::get('/admin/attendance/list', function (Request $request, AdminAttendanceService $service) {
    if ($request->user()->role !== 'admin') {
        abort(403);
    }

    return view(
        'admin.admin-attendance-list',
        $service->getAttendanceList($request->query('date'))
    );
})
    ->middleware('auth')
    ->name('admin.attendance.list');
