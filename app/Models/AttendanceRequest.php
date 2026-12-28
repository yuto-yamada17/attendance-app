<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceRequest extends Model
{
    protected $fillable = [
        'attendance_id',
        'clock_in',
        'clock_out',
        'comment',
        'status',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'status' => 'integer',
        'approved_at' => 'datetime',
    ];

    /**
     * 修正申請に紐づく勤怠情報を取得する
     *
     * @return BelongsTo 勤怠情報とのリレーション
     */
    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    /**
     * 修正申請を承認した管理者を取得する
     *
     * @return BelongsTo 承認者とのリレーション
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * 修正申請に紐づく休憩情報を取得する
     *
     * @return HasMany 休憩情報とのリレーション
     */
    public function breaktimes(): HasMany
    {
        return $this->hasMany(Breaktime::class);
    }

    /**
     * 修正申請の承認状況を取得する
     *
     * @return string 承認待ちまたは承認済み
     */
    public function getApprovalStatusAttribute(): string
    {
        return $this->status === 0 ? '承認待ち' : '承認済み';
    }

    /**
     * 修正申請の申請日を取得する
     *
     * @return Carbon|null 申請日時
     */
    public function getApplicationDateAttribute(): ?Carbon
    {
        return $this->created_at;
    }

    /**
     * 修正申請に紐づくユーザーを取得する
     *
     * @return User|null 申請者のユーザー情報
     */
    public function getUserAttribute(): ?User
    {
        return $this->attendance?->user;
    }

    /**
     * 修正申請に紐づく勤怠情報を取得する
     *
     * @return Attendance|null 勤怠情報
     */
    public function getAttendanceRecordAttribute(): ?Attendance
    {
        return $this->attendance;
    }

    /**
     * 修正対象の勤怠日を取得する
     *
     * @return Carbon|null 勤怠日
     */
    public function getNewDateAttribute(): ?Carbon
    {
        return $this->attendance
            ? Carbon::parse($this->attendance->date)
            : null;
    }

    /**
     * 修正申請で指定された出勤時間を取得する
     *
     * @return string|null 修正後の出勤時間
     */
    public function getNewClockInAttribute(): ?string
    {
        return $this->clock_in;
    }

    /**
     * 修正申請で指定された退勤時間を取得する
     *
     * @return string|null 修正後の退勤時間
     */
    public function getNewClockOutAttribute(): ?string
    {
        return $this->clock_out;
    }

    /**
     * 修正申請で指定された休憩情報を取得する
     *
     * @return Collection 申請された休憩情報のコレクション
     */
    public function getProposalBreaksAttribute(): Collection
    {
        return $this->breaktimes;
    }
}
