<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** An agent's wish to change their own details: nothing changes until an admin approves it. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profile_change_requests', function (Blueprint $table) {
            $table->increments('request_id');
            $table->unsignedInteger('user_id');
            $table->text('new_values')->comment('JSON: field => new value');
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');
            $table->unsignedInteger('reviewed_by')->nullable();
            $table->dateTime('reviewed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['status', 'created_at'], 'idx_pcr_status');
            $table->index(['user_id', 'status'], 'idx_pcr_user');

            $table->foreign('user_id', 'fk_pcr_user')->references('user_id')->on('users')->cascadeOnDelete();
            $table->foreign('reviewed_by', 'fk_pcr_reviewer')->references('user_id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_change_requests');
    }
};
