<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Services\AdminAttendanceService;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

    /**
     * 指定されたスタッフの月次勤怠情報をCSVで出力する
     *
     * @param Request $request HTTPリクエスト
     * @param AdminAttendanceService $service 月次勤怠情報を取得するサービス
     * @return StreamedResponse CSVダウンロードレスポンス
     */
    public function export(
        Request $request,
        AdminAttendanceService $service
    ): StreamedResponse {
        abort_unless($request->user()?->role === 'admin', 403);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'year_month' => ['required', 'date_format:Y-m'],
        ]);

        $user = User::where('role', 'user')
            ->findOrFail($validated['user_id']);

        $data = $service->getMonthlyAttendance(
            $user,
            $validated['year_month']
        );

        $records = $data['formattedAttendanceRecords'];

        $fileName = 'attendance_' . $validated['year_month'] . '.csv';

        return response()->streamDownload(function () use ($records) {
            $handle = fopen('php://output', 'w');

            // Excelで文字化けしないようにBOMを付与
            fwrite($handle, "\xEF\xBB\xBF");

            // CSVヘッダー
            fputcsv($handle, [
                '日付',
                '出勤時間',
                '退勤時間',
                '休憩時間',
                '合計勤務時間',
            ], ',', '"', '\\', "\r\n");

            // 勤怠情報
            foreach ($records as $record) {
                fputcsv($handle, [
                    $record['date'],
                    $record['clock_in'],
                    $record['clock_out'],
                    $record['total_break_time'],
                    $record['total_time'],
                ], ',', '"', '\\', "\r\n");
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
