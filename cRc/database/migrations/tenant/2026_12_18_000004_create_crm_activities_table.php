<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * CRM activities: what was done with a lead (call, email, meeting, note). Append-only, like the support desk's
     * conversation log. This is the one `crm_activities` table of the CRM plan (Milestone 6 adds planning columns such as
     * due dates and reminders, and links to accounts, contacts and deals).
     */
    public function up(): void
    {
        Schema::create('crm_activities', function (Blueprint $table) {
            $table->increments('crm_activity_id');
            $table->unsignedInteger('crm_lead_id');
            $table->unsignedInteger('user_id')->comment('who logged it (always the signed-in user)');
            $table->enum('kind', ['call', 'email', 'meeting', 'note']);
            $table->text('body');
            $table->dateTime('occurred_at')->comment('UTC');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['crm_lead_id', 'occurred_at'], 'idx_crm_activities_lead');
            $table->index('user_id', 'idx_crm_activities_user');

            $table->foreign('crm_lead_id', 'fk_crm_activities_lead')
                ->references('crm_lead_id')->on('crm_leads')->cascadeOnDelete();
            $table->foreign('user_id', 'fk_crm_activities_user')
                ->references('user_id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_activities');
    }
};
