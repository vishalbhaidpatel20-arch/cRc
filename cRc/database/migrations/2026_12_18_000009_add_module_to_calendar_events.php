<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A personal plan belongs to the Support Desk (blue) or to the CRM (pink): it shows on that desk's calendar and its reminder goes to that desk's bell. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calendar_events', function (Blueprint $table) {
            $table->enum('module', ['support', 'crm'])->default('support')->after('user_id');
            $table->index(['user_id', 'module', 'start_at'], 'idx_ce_user_module_start');
        });
    }

    public function down(): void
    {
        Schema::table('calendar_events', function (Blueprint $table) {
            $table->dropIndex('idx_ce_user_module_start');
            $table->dropColumn('module');
        });
    }
};
