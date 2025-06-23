<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Sermon extends Model
{
    use HasUuids;

    // Table name in Supabase
    protected $table = 'sermons';

    // Fields you can fill
    protected $fillable = ['title', 'date'];

    // Attributes to cast
    protected $casts = [
        'date' => 'date',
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
}
