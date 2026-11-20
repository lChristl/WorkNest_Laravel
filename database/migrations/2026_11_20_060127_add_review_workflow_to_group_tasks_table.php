<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('group_tasks', function (Blueprint $table) {
            // What the Flutter app sends: a subject, a status and a contribution percentage
            $table->string('subject')->nullable()->after('name');
            $table->string('status')->default('pending')->after('priority'); // pending, submitted, approved, rejected
            $table->unsignedTinyInteger('contribution_percent')->default(0)->after('status');

            // Member hands the task in
            $table->text('submission_note')->nullable();
            $table->timestamp('submitted_at')->nullable();

            // Leader reviews it
            $table->text('review_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();

            $table->index(['group_id', 'status']);
        });

        // Tasks that were already finished under the old progress flow
        DB::table('group_tasks')->where('progress', '>=', 100)->update(['status' => 'approved']);

        // Extra safety on Postgres: only allow valid values
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE group_tasks ADD CONSTRAINT group_tasks_status_check CHECK (status IN ('pending','submitted','approved','rejected'))");
            DB::statement('ALTER TABLE group_tasks ADD CONSTRAINT group_tasks_contribution_check CHECK (contribution_percent BETWEEN 0 AND 100)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE group_tasks DROP CONSTRAINT IF EXISTS group_tasks_status_check');
            DB::statement('ALTER TABLE group_tasks DROP CONSTRAINT IF EXISTS group_tasks_contribution_check');
        }

        Schema::table('group_tasks', function (Blueprint $table) {
            $table->dropIndex(['group_id', 'status']);
            $table->dropColumn([
                'subject',
                'status',
                'contribution_percent',
                'submission_note',
                'submitted_at',
                'review_note',
                'reviewed_at',
            ]);
        });
    }
};