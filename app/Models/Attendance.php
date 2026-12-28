<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attendance extends Model
{
    protected $fillable = [
        'user_id',
        'date',
        'clock_in',
        'clock_out',
        'comment',
    ];

    /**
     * 勤怠情報に紐づくユーザーを取得する
     *
     * @return BelongsTo ユーザーとのリレーション
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 勤怠情報に紐づく休憩情報を取得する
     *
     * @return HasMany 休憩情報とのリレーション
     */
    public function breaktimes(): HasMany
    {
        return $this->hasMany(Breaktime::class);
    }

    /**
     * 勤怠情報に紐づく修正申請を取得する
     *
     * @return HasMany 勤怠修正申請とのリレーション
     */
    public function attendanceRequests(): HasMany
    {
        return $this->hasMany(AttendanceRequest::class);
    }
}
