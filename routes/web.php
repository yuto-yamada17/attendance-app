<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use App\Services\AdminAttendanceService;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceCorrectionRequestController;

// トップページ
Route::get('/', function () {
    return view('welcome');
});

// 管理者ログイン画面
Route::get('/admin/login', function () {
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

// 一般ユーザーの勤怠打刻
Route::middleware('auth')->group(function () {
    // 勤怠登録画面
    Route::get('/attendance', [AttendanceController::class, 'index'])
        ->name('attendance.index');

    // 勤怠打刻処理
    Route::post('/attendance', [AttendanceController::class, 'store'])
        ->name('attendance.store');

    // 勤怠一覧画面
    Route::get('/attendance/list', [AttendanceController::class, 'list'])
        ->name('attendance.list');

    // 勤怠詳細画面
    Route::get('/attendance/{id}', [AttendanceController::class, 'show'])
        ->name('attendance.detail');

    // 勤怠修正申請処理
    Route::post('/attendance/{id}', [AttendanceCorrectionRequestController::class, 'store'])
        ->name('attendance.correction.store');

    // 修正申請一覧画面
    Route::get('/stamp_correction_request/list', [AttendanceCorrectionRequestController::class, 'index'])
        ->name('attendance.correction.list');

    // 修正申請詳細画面
    Route::get('/application/{id}', [
        AttendanceCorrectionRequestController::class,
        'show'
    ])->name('attendance.correction.detail');
});
