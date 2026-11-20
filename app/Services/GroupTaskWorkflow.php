<?php

namespace App\Services;

use App\Models\GroupTask;
use Illuminate\Support\Facades\DB;

class GroupTaskWorkflow
{
    // A member hands in a task (new or sent back). Returns false if it is not allowed right now.
    public function submit(GroupTask $task, ?string $note): bool
    {
        return DB::transaction(function () use ($task, $note) {
            $fresh = GroupTask::whereKey($task->id)->lockForUpdate()->first();

            if (! $fresh || ! $fresh->canBeSubmitted()) {
                return false;
            }

            $fresh->update([
                'status' => GroupTask::SUBMITTED,
                'submission_note' => $note,
                'submitted_at' => now(),
            ]);

            return true;
        });
    }

    // The leader approves or rejects a submitted task and sets its contribution percentage.
    // Returns false if the task is not waiting for review (so a double click can never count twice).
    public function review(GroupTask $task, bool $approve, int $percent, ?string $note): bool
    {
        return DB::transaction(function () use ($task, $approve, $percent, $note) {
            $fresh = GroupTask::whereKey($task->id)->lockForUpdate()->first();

            if (! $fresh || ! $fresh->isWaitingForReview()) {
                return false;
            }

            $changes = [
                'status' => $approve ? GroupTask::APPROVED : GroupTask::REJECTED,
                'contribution_percent' => $percent,
                'review_note' => $note,
                'reviewed_at' => now(),
            ];

            // Keep the old progress bars sensible until the web pages are switched over
            if ($approve) {
                $changes['progress'] = 100;
                $changes['progress_updated_at'] = now();
            }

            $fresh->update($changes);

            return true;
        });
    }
}