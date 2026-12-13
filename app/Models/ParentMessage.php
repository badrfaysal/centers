<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParentMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'child_id',
        'specialist_id',
        'session_schedule_id',
        'recipient_type',
        'sender_role',
        'status',
        'is_urgent',
        'parent_name',
        'subject',
        'message',
        'doctor_reply',
        'admin_notes',
        'replied_by',
        'replied_at',
        'acknowledged_at',
        'read_at',
    ];

    protected $casts = [
        'is_urgent'       => 'boolean',
        'replied_at'      => 'datetime',
        'acknowledged_at' => 'datetime',
        'read_at'         => 'datetime',
    ];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function specialist(): BelongsTo
    {
        return $this->belongsTo(Specialist::class);
    }

    public function sessionSchedule(): BelongsTo
    {
        return $this->belongsTo(SessionSchedule::class);
    }
}