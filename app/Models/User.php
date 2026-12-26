<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    // ユーザーに紐づく勤怠記録
    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    // ユーザーが承認した修正申請
    public function approvedAttendanceRequests()
    {
        return $this->hasMany(AttendanceRequest::class, 'approved_by');
    }

    // 管理者ユーザーかどうかを判定
    public function getAdminStatusAttribute()
    {
        return $this->role === 'admin';
    }
}
