<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Leads: conversion links and the campaign they came from.
 * Activities: the one crm_activities table now also holds planned work (Tasks, Meetings and Calls pages are filtered
 * views of it), with optional links to an account, contact or deal as well as a lead.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('crm_leads', function (Blueprint $table) {
            $table->unsignedInteger('crm_campaign_id')->nullable()->after('crm_source_id');
            $table->dateTime('converted_at')->nullable()->after('is_active')->comment('UTC; a converted lead is read-only');
            $table->unsignedInteger('converted_account_id')->nullable()->after('converted_at');
            $table->unsignedInteger('converted_contact_id')->nullable()->after('converted_account_id');
            $table->unsignedInteger('converted_deal_id')->nullable()->after('converted_contact_id');

            $table->index('crm_campaign_id', 'idx_crm_leads_campaign');
            $table->foreign('crm_campaign_id', 'fk_crm_leads_campaign')->references('crm_campaign_id')->on('crm_campaigns')->nullOnDelete();
            $table->foreign('converted_account_id', 'fk_crm_leads_conv_account')->references('crm_account_id')->on('crm_accounts')->nullOnDelete();
            $table->foreign('converted_contact_id', 'fk_crm_leads_conv_contact')->references('crm_contact_id')->on('crm_contacts')->nullOnDelete();
            $table->foreign('converted_deal_id', 'fk_crm_leads_conv_deal')->references('crm_deal_id')->on('crm_deals')->nullOnDelete();
        });

        Schema::table('crm_activities', function (Blueprint $table) {
            $table->unsignedInteger('crm_lead_id')->nullable()->change();
            $table->unsignedInteger('crm_account_id')->nullable()->after('crm_lead_id');
            $table->unsignedInteger('crm_contact_id')->nullable()->after('crm_account_id');
            $table->unsignedInteger('crm_deal_id')->nullable()->after('crm_contact_id');
            $table->string('title', 200)->nullable()->after('kind');
            $table->text('body')->nullable()->change();
            $table->dateTime('due_at')->nullable()->after('body')->comment('UTC; when planned work is due or starts');
            $table->unsignedSmallInteger('duration_minutes')->nullable()->after('due_at');
            $table->enum('status', ['open', 'done', 'cancelled'])->default('done')->after('duration_minutes');
            $table->enum('outcome', ['connected', 'no_answer', 'voicemail'])->nullable()->after('status')->comment('calls');
            $table->unsignedSmallInteger('remind_minutes')->nullable()->after('outcome')->comment('remind this long before due_at; NULL = no reminder');
            $table->dateTime('reminded_at')->nullable()->after('remind_minutes')->comment('UTC; set once the reminder is claimed');
            $table->dateTime('occurred_at')->nullable()->change();

            $table->index(['user_id', 'status', 'due_at'], 'idx_crm_activities_plan');
            $table->index(['status', 'reminded_at', 'due_at'], 'idx_crm_activities_remind');
            $table->index(['kind', 'status', 'due_at'], 'idx_crm_activities_kind');
            $table->index('crm_account_id', 'idx_crm_activities_account');
            $table->index('crm_contact_id', 'idx_crm_activities_contact');
            $table->index('crm_deal_id', 'idx_crm_activities_deal');
            $table->foreign('crm_account_id', 'fk_crm_activities_account')->references('crm_account_id')->on('crm_accounts')->cascadeOnDelete();
            $table->foreign('crm_contact_id', 'fk_crm_activities_contact')->references('crm_contact_id')->on('crm_contacts')->cascadeOnDelete();
            $table->foreign('crm_deal_id', 'fk_crm_activities_deal')->references('crm_deal_id')->on('crm_deals')->cascadeOnDelete();
        });

        // enum change: add "task" (raw: enum changes are clearer in SQL).
        DB::statement("ALTER TABLE crm_activities MODIFY kind ENUM('call','email','meeting','note','task') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE crm_activities MODIFY kind ENUM('call','email','meeting','note') NOT NULL");

        Schema::table('crm_activities', function (Blueprint $table) {
            $table->dropForeign('fk_crm_activities_account');
            $table->dropForeign('fk_crm_activities_contact');
            $table->dropForeign('fk_crm_activities_deal');
            $table->dropIndex('idx_crm_activities_plan');
            $table->dropIndex('idx_crm_activities_remind');
            $table->dropIndex('idx_crm_activities_kind');
            $table->dropIndex('idx_crm_activities_account');
            $table->dropIndex('idx_crm_activities_contact');
            $table->dropIndex('idx_crm_activities_deal');
            $table->dropColumn(['crm_account_id', 'crm_contact_id', 'crm_deal_id', 'title', 'due_at', 'duration_minutes', 'status', 'outcome', 'remind_minutes', 'reminded_at']);
        });

        Schema::table('crm_leads', function (Blueprint $table) {
            $table->dropForeign('fk_crm_leads_campaign');
            $table->dropForeign('fk_crm_leads_conv_account');
            $table->dropForeign('fk_crm_leads_conv_contact');
            $table->dropForeign('fk_crm_leads_conv_deal');
            $table->dropIndex('idx_crm_leads_campaign');
            $table->dropColumn(['crm_campaign_id', 'converted_at', 'converted_account_id', 'converted_contact_id', 'converted_deal_id']);
        });
    }
};
