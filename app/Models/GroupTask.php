<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class GroupTask extends Model
{
    // The life of a group task
    public const PENDING = 'pending';     // assigned, not handed in yet
    public const SUBMITTED = 'submitted'; // member handed it in, waiting for the leader
    public const APPROVED = 'approved';   // leader accepted it, the contribution counts
    public const REJECTED = 'rejected';   // leader sent it back, the member can resubmit

    protected $fillable = [
        'group_id',
        'assigned_to',
        'created_by',
        'name',
        'subject',
        'description',
        'priority',
        'status',
        'contribution_percent',
        'submission_note',
        'submitted_at',
        'review_note',
        'reviewed_at',
        'deadline',
        // Old progress flow (kept until the web pages are switched over)
        'progress',
        'progress_note',
        'progress_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'date',
            'contribution_percent' => 'integer',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'progress' => 'integer',
            'progress_updated_at' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Every progress report ever sent for this task (old flow)
    public function updates(): HasMany
    {
        return $this->hasMany(GroupTaskUpdate::class);
    }

    // Only the newest report (old flow)
    public function latestUpdate(): HasOne
    {
        return $this->hasOne(GroupTaskUpdate::class)->latestOfMany();
    }

    public function isApproved(): bool
    {
        return $this->status === self::APPROVED;
    }

    // The assigned member may hand it in when it is new or was sent back
    public function canBeSubmitted(): bool
    {
        return in_array($this->status, [self::PENDING, self::REJECTED], true);
    }

    public function isWaitingForReview(): bool
    {
        return $this->status === self::SUBMITTED;
    }
}