<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** CRM accounts (companies) and their contacts. SEPARATE from the support desk's companies/contacts (user's rule). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_accounts', function (Blueprint $table) {
            $table->increments('crm_account_id');
            $table->string('name', 150);
            $table->string('industry', 100)->nullable();
            $table->string('website', 190)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('city', 80)->nullable();
            $table->string('country', 80)->nullable();
            $table->unsignedInteger('owner_id');
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['owner_id', 'is_active'], 'idx_crm_accounts_owner');
            $table->index(['is_active', 'name'], 'idx_crm_accounts_name');
            $table->index('city', 'idx_crm_accounts_city');
            $table->index('industry', 'idx_crm_accounts_industry');
            $table->foreign('owner_id', 'fk_crm_accounts_owner')->references('user_id')->on('users')->restrictOnDelete();
        });

        Schema::create('crm_contacts', function (Blueprint $table) {
            $table->increments('crm_contact_id');
            $table->unsignedInteger('crm_account_id');
            $table->string('name', 120);
            $table->string('email', 190)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('whatsapp', 30)->nullable();
            $table->string('designation', 100)->nullable();
            $table->string('department', 100)->nullable();
            $table->unsignedInteger('owner_id');
            $table->boolean('is_active')->default(true);
            $table->dateTime('last_contacted_at')->nullable()->comment('UTC; set when a call or meeting with them is done');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['crm_account_id', 'is_active'], 'idx_crm_contacts_account');
            $table->index(['owner_id', 'is_active'], 'idx_crm_contacts_owner');
            $table->index(['is_active', 'name'], 'idx_crm_contacts_name');
            $table->foreign('crm_account_id', 'fk_crm_contacts_account')->references('crm_account_id')->on('crm_accounts')->restrictOnDelete();
            $table->foreign('owner_id', 'fk_crm_contacts_owner')->references('user_id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_contacts');
        Schema::dropIfExists('crm_accounts');
    }
};
