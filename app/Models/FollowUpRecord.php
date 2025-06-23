<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class FollowUpRecord extends Model
{
    use HasUuids;

    // Table name in Supabase
    protected $table = 'follow_up_records';

    protected $fillable = ['member_id', 'followup_date', 'notes', 'status'];

    protected $casts = [
        'followup_date' => 'date',
        'status' => 'boolean',
    ];

    // Primary Key Settings
    protected $primaryKey = 'id';
    protected $keyType = 'string';
    public $incrementing = false;

    // Relationships
    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}
