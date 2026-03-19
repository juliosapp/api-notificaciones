<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('fcm_projects', function (Blueprint $table) {
            if (!Schema::hasColumn('fcm_projects', 'service_account_path')) {
                $table->string('service_account_path')->nullable()->after('service_account_json');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fcm_projects', function (Blueprint $table) {
            $table->dropColumn('service_account_path');
        });
    }
};
