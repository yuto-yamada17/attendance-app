<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Breaktime extends Model
{
    protected $fillable = [
        'attendance_id',
        'attendance_request_id',
        'break_start',
        'break_end',
    ];

    public function attendance()
    {
        return $this->belongsTo(Attendance::class);
    }

    public function attendanceRequest()
    {
        return $this->belongsTo(AttendanceRequest::class);
    }

    public function getBreakInAttribute()
    {
        return $this->break_start;
    }

    public function getBreakOutAttribute()
    {
        return $this->break_end;
    }
}
