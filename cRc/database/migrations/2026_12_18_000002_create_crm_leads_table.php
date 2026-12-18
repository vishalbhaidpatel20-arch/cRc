<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_leads', function (Blueprint $table) {
            $table->increments('crm_lead_id');
            $table->string('name', 120);
            $table->string('company_name', 150)->nullable()->comment('free text: a lead has no CRM account yet');
            $table->string('email', 190)->nullable();
            $table->string('phone', 30)->nullable();
            $table->unsignedInteger('crm_source_id')->nullable();
            $table->enum('status', ['new', 'contacted', 'qualified', 'lost'])->default('new');
            $table->unsignedTinyInteger('score')->default(0)->comment('0-100');
            $table->unsignedInteger('owner_id')->comment('the user who owns the lead; agents only see their own');
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['owner_id', 'status'], 'idx_crm_leads_owner_status');
            $table->index('crm_source_id', 'idx_crm_leads_source');
            $table->index('created_at', 'idx_crm_leads_created');

            $table->foreign('crm_source_id', 'fk_crm_leads_source')
                ->references('crm_source_id')->on('crm_sources')->nullOnDelete();
            $table->foreign('owner_id', 'fk_crm_leads_owner')
                ->references('user_id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_leads');
    }
};
