<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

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

    public function attendance()
    {
        return $this->belongsTo(Attendance::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function breaktimes()
    {
        return $this->hasMany(Breaktime::class);
    }

    public function getApprovalStatusAttribute(): string
    {
        return $this->status === 0 ? '承認待ち' : '承認済み';
    }

    public function getApplicationDateAttribute()
    {
        return $this->created_at;
    }

    public function getUserAttribute()
    {
        return $this->attendance?->user;
    }

    public function getAttendanceRecordAttribute()
    {
        return $this->attendance;
    }

    public function getNewDateAttribute()
    {
        return $this->attendance
            ? Carbon::parse($this->attendance->date)
            : null;
    }

    public function getNewClockInAttribute()
    {
        return $this->clock_in;
    }

    public function getNewClockOutAttribute()
    {
        return $this->clock_out;
    }

    public function getProposalBreaksAttribute()
    {
        return $this->breaktimes;
    }
}
