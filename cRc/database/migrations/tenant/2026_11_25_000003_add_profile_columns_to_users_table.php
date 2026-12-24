<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Staff details shown on the agent profile page (like a company contact's position, department and WhatsApp). */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('whatsapp_no', 30)->nullable()->after('phone');
            $table->string('designation', 100)->nullable()->after('whatsapp_no');
            $table->string('department', 100)->nullable()->after('designation');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['whatsapp_no', 'designation', 'department']);
        });
    }
};
