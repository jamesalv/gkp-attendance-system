<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    use HasUuids;

    // Table name in Supabase
    protected $table = 'members';

    // Fields you can fill
    protected $fillable = ['name', 'phone', 'address', 'birth_date', 'last_attendance', 'qr_code_path', 'type', 'description'];

    // Attributes to cast
    protected $casts = [
        'birth_date' => 'date',
        'last_attendance' => 'date',
    ];

    // Primary Key Settings
    protected $primaryKey = 'id';
    protected $keyType = 'string';
    public $incrementing = false;

    // Relationships
    public function attendanceRecords()
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function followUpRecords()
    {
        return $this->hasMany(FollowUpRecord::class);
    }
}
