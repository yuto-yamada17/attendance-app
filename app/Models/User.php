<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    /**
     * ユーザーに紐づく勤怠記録を取得する
     *
     * @return HasMany 勤怠情報とのリレーション
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * ユーザーが承認した勤怠修正申請を取得する
     *
     * @return HasMany 承認した勤怠修正申請とのリレーション
     */
    public function approvedAttendanceRequests(): HasMany
    {
        return $this->hasMany(AttendanceRequest::class, 'approved_by');
    }

    /**
     * ユーザーが管理者かどうかを判定する
     *
     * @return bool 管理者の場合はtrue
     */
    public function getAdminStatusAttribute(): bool
    {
        return $this->role === 'admin';
    }
}
