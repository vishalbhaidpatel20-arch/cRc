<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_sources', function (Blueprint $table) {
            $table->increments('crm_source_id');
            $table->string('name', 60)->unique('uq_crm_sources_name');
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();
        });

        // Where leads come from. Fixed to start with (editable on the Setup page later). Mirrored in 03_seed.sql.
        DB::table('crm_sources')->insert(array_map(
            fn (string $name) => ['name' => $name, 'is_active' => true],
            ['Website', 'Instagram', 'IndiaMART', 'Referral', 'Campaign', 'Cold call', 'Manual', 'Other'],
        ));
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_sources');
    }
};
