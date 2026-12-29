<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceCorrectionRequestController;
use App\Http\Controllers\AdminAttendanceController;
use App\Http\Controllers\AdminStaffController;
use App\Http\Controllers\AdminCorrectionRequestController;

// トップページ
Route::get('/', function () {
    return view('welcome');
});

// 管理者ログイン画面
Route::get('/admin/login', function () {
    return view('admin.admin-login');
})->name('admin.login');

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
})->name('admin.logout');

// ログイン必須のルート
Route::middleware('auth')->group(function () {

    // 管理者専用CSV出力
    Route::post('/export', [AdminStaffController::class, 'export'])
        ->name('admin.staff.attendance.export');

    // 管理者専用
    Route::prefix('admin')->name('admin.')->group(function () {

        // 日次勤怠一覧画面
        Route::get('/attendance/list', [AdminAttendanceController::class, 'index'])
            ->name('attendance.list');

        // 勤怠詳細画面
        Route::get('/attendance/{id}', [AdminAttendanceController::class, 'show'])
            ->name('attendance.detail');

        // 勤怠の直接修正
        Route::patch('/attendance/{id}', [AdminAttendanceController::class, 'update'])
            ->name('attendance.update');

        // スタッフ一覧画面
        Route::get('/staff/list', [AdminStaffController::class, 'index'])
            ->name('staff.list');

        // スタッフ別月次勤怠一覧画面
        Route::get('/attendance/staff/{id}', [AdminStaffController::class, 'show'])
            ->name('staff.attendance.monthly');
    });

    // 管理者の修正申請詳細画面
    Route::get('/stamp_correction_request/approve/{id}', [AdminCorrectionRequestController::class, 'show'])
        ->name('admin.correction.approve.detail');

    // 管理者の修正申請承認処理
    Route::post('/stamp_correction_request/approve/{id}', [AdminCorrectionRequestController::class, 'approve'])
        ->name('admin.correction.approve');

    // 一般ユーザーの勤怠機能
    Route::middleware('verified')->group(function () {

        // 勤怠登録画面
        Route::get('/attendance', [AttendanceController::class, 'index'])
            ->name('attendance.index');

        // 勤怠打刻処理
        Route::post('/attendance', [AttendanceController::class, 'store'])
            ->name('attendance.store');

        // 勤怠一覧画面
        Route::get('/attendance/list', [AttendanceController::class, 'list'])
            ->name('attendance.list');

        // 勤怠詳細画面へのリダイレクト
        Route::get('/attendance/{id}', function (Request $request, $id) {
            if ($request->user()->role === 'admin') {
                return redirect()->route('admin.attendance.detail', ['id' => $id]);
            }

            abort_unless($request->user()->role === 'user', 403);

            return redirect()->route('attendance.detail', ['id' => $id]);
        });

        // 一般ユーザーの勤怠詳細画面
        Route::get('/attendance/detail/{id}', [AttendanceController::class, 'show'])
            ->name('attendance.detail');

        // 勤怠修正申請処理
        Route::post('/attendance/{id}', [AttendanceCorrectionRequestController::class, 'store'])
            ->name('attendance.correction.store');

        // 修正申請一覧画面（一般ユーザー・管理者共通）
        Route::get('/stamp_correction_request/list', [AttendanceCorrectionRequestController::class, 'index'])
            ->name('attendance.correction.list');

        // 一般ユーザーの修正申請詳細画面
        Route::get('/application/{id}', [AttendanceCorrectionRequestController::class, 'show'])
            ->name('attendance.correction.detail');
    });
});
