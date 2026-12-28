<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Breaktime extends Model
{
    protected $fillable = [
        'attendance_id',
        'attendance_request_id',
        'break_start',
        'break_end',
    ];

    /**
     * 休憩情報に紐づく勤怠情報を取得する
     *
     * @return BelongsTo 勤怠情報とのリレーション
     */
    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    /**
     * 休憩情報に紐づく勤怠修正申請を取得する
     *
     * @return BelongsTo 勤怠修正申請とのリレーション
     */
    public function attendanceRequest(): BelongsTo
    {
        return $this->belongsTo(AttendanceRequest::class);
    }

    /**
     * 休憩開始時間を取得する
     *
     * @return string|null 休憩開始時間
     */
    public function getBreakInAttribute(): ?string
    {
        return $this->break_start;
    }

    /**
     * 休憩終了時間を取得する
     *
     * @return string|null 休憩終了時間
     */
    public function getBreakOutAttribute(): ?string
    {
        return $this->break_end;
    }
}
