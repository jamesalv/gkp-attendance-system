<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class AttendanceRecord extends Model
{
    use HasUuids;
    // Table name in Supabase
    protected $table = 'attendance_records';

    protected $fillable = ['member_id', 'sermon_id'];

    // Change created at to fill in checkin_time in the Supabase column
    const CREATED_AT = 'checkin_time';
    const UPDATED_AT = 'updated_at';

    // Primary Key Settings
    protected $primaryKey = 'id';
    protected $keyType = 'string';
    public $incrementing = false;

    // Relationships
    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function sermon()
    {
        return $this->belongsTo(Sermon::class);
    }

    // Helper Functions
    // Make sure that member_id and sermon_id is unique, if this returns true then the member
    // Has already checked in for that sermon
    public static function hasAttended($memberId, $sermonId)
    {
        return static::where('member_id', $memberId)
            ->where('sermon_id', $sermonId)
            ->exists();
    }
}
