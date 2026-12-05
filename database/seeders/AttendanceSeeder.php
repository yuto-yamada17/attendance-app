<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class AttendanceSeeder extends Seeder
{

    public function run(): void
    {
        // 一般ユーザーを取得
        $users = User::where('role', 'user')->get();

        foreach ($users as $user) {
            // 過去5日分の勤怠を作成
            for ($i = 1; $i <= 5; $i++) {
                $date = Carbon::today()->subDays($i)->toDateString();

                Attendance::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'date' => $date,
                    ],
                    [
                        'clock_in' => '09:00:00',
                        'clock_out' => '18:00:00',
                        'comment' => null,
                    ]
                );
            }
        }
    }
}
