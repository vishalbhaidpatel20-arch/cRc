<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** When a ticket became "resolved" (set by the Ticket model), so "resolved today" per agent is exact. */
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dateTime('resolved_at')->nullable()->after('due_at');
            $table->index(['assigned_to', 'resolved_at'], 'idx_tickets_assignee_resolved');
        });

        // Tickets resolved before this column existed: the last change is the best guess.
        DB::table('tickets')->where('status', 'resolved')->whereNull('resolved_at')->update(['resolved_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex('idx_tickets_assignee_resolved');
            $table->dropColumn('resolved_at');
        });
    }
};
