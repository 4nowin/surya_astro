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
        if (!Schema::hasColumn('chat_sessions', 'service_id')) {
            Schema::table('chat_sessions', function (Blueprint $table) {
                $table->unsignedBigInteger('service_id')->nullable()->after('astrologer_id')->index();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('chat_sessions', 'service_id')) {
            Schema::table('chat_sessions', function (Blueprint $table) {
                $table->dropColumn('service_id');
            });
        }
    }
};
