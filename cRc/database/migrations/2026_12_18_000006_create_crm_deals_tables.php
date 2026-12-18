<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** CRM deals and their append-only stage history. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_deals', function (Blueprint $table) {
            $table->increments('crm_deal_id');
            $table->string('name', 150);
            $table->unsignedInteger('crm_account_id');
            $table->unsignedInteger('crm_contact_id')->nullable();
            $table->unsignedInteger('crm_lead_id')->nullable()->comment('the lead it was converted from');
            $table->enum('stage', ['qualified', 'proposal', 'negotiation', 'won', 'lost'])->default('qualified');
            $table->decimal('amount', 14, 2)->default(0)->comment('INR');
            $table->unsignedTinyInteger('chance')->default(20)->comment('0-100 %');
            $table->date('expected_close')->nullable();
            $table->unsignedInteger('owner_id');
            $table->boolean('is_active')->default(true);
            $table->dateTime('closed_at')->nullable()->comment('UTC; set when won or lost');
            $table->string('lost_reason', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['owner_id', 'stage'], 'idx_crm_deals_owner_stage');
            $table->index(['is_active', 'stage', 'expected_close'], 'idx_crm_deals_stage_close');
            $table->index('crm_account_id', 'idx_crm_deals_account');
            $table->index('crm_contact_id', 'idx_crm_deals_contact');
            $table->index('crm_lead_id', 'idx_crm_deals_lead');
            $table->foreign('crm_account_id', 'fk_crm_deals_account')->references('crm_account_id')->on('crm_accounts')->restrictOnDelete();
            $table->foreign('crm_contact_id', 'fk_crm_deals_contact')->references('crm_contact_id')->on('crm_contacts')->nullOnDelete();
            $table->foreign('crm_lead_id', 'fk_crm_deals_lead')->references('crm_lead_id')->on('crm_leads')->nullOnDelete();
            $table->foreign('owner_id', 'fk_crm_deals_owner')->references('user_id')->on('users')->restrictOnDelete();
        });

        Schema::create('crm_deal_stage_history', function (Blueprint $table) {
            $table->increments('crm_deal_stage_id');
            $table->unsignedInteger('crm_deal_id');
            $table->enum('from_stage', ['qualified', 'proposal', 'negotiation', 'won', 'lost'])->nullable()->comment('NULL = created');
            $table->enum('to_stage', ['qualified', 'proposal', 'negotiation', 'won', 'lost']);
            $table->unsignedInteger('user_id');
            $table->timestamp('changed_at')->useCurrent();

            $table->index(['crm_deal_id', 'changed_at'], 'idx_crm_dsh_deal');
            $table->foreign('crm_deal_id', 'fk_crm_dsh_deal')->references('crm_deal_id')->on('crm_deals')->cascadeOnDelete();
            $table->foreign('user_id', 'fk_crm_dsh_user')->references('user_id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_deal_stage_history');
        Schema::dropIfExists('crm_deals');
    }
};
