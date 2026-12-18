<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** CRM campaigns and their members (a lead or a contact). Tracking only: nothing is sent from here. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_campaigns', function (Blueprint $table) {
            $table->increments('crm_campaign_id');
            $table->string('name', 150);
            $table->enum('channel', ['email', 'whatsapp', 'sms', 'event', 'social', 'other'])->default('email');
            $table->enum('status', ['planned', 'active', 'completed', 'cancelled'])->default('planned');
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->decimal('budget', 14, 2)->default(0)->comment('INR');
            $table->unsignedInteger('owner_id');
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['owner_id', 'status'], 'idx_crm_campaigns_owner');
            $table->index(['is_active', 'status', 'starts_on'], 'idx_crm_campaigns_status');
            $table->foreign('owner_id', 'fk_crm_campaigns_owner')->references('user_id')->on('users')->restrictOnDelete();
        });

        Schema::create('crm_campaign_members', function (Blueprint $table) {
            $table->increments('crm_campaign_member_id');
            $table->unsignedInteger('crm_campaign_id');
            $table->unsignedInteger('crm_lead_id')->nullable();
            $table->unsignedInteger('crm_contact_id')->nullable();
            $table->enum('status', ['added', 'contacted', 'responded'])->default('added');
            $table->dateTime('responded_at')->nullable()->comment('UTC');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['crm_campaign_id', 'crm_lead_id'], 'uq_crm_cm_lead');
            $table->unique(['crm_campaign_id', 'crm_contact_id'], 'uq_crm_cm_contact');
            $table->index(['crm_campaign_id', 'status'], 'idx_crm_cm_status');
            $table->foreign('crm_campaign_id', 'fk_crm_cm_campaign')->references('crm_campaign_id')->on('crm_campaigns')->cascadeOnDelete();
            $table->foreign('crm_lead_id', 'fk_crm_cm_lead')->references('crm_lead_id')->on('crm_leads')->cascadeOnDelete();
            $table->foreign('crm_contact_id', 'fk_crm_cm_contact')->references('crm_contact_id')->on('crm_contacts')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_campaign_members');
        Schema::dropIfExists('crm_campaigns');
    }
};
