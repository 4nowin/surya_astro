<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('email_verification_otps')) {
            Schema::create('email_verification_otps', function (Blueprint $table) {
                $table->id();
                $table->string('email')->index();
                $table->string('user_type', 16)->default('user');
                $table->string('otp_code');
                $table->timestamp('expires_at');
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->timestamp('created_at')->nullable();

                $table->index(['email', 'user_type']);
            });
        }

        if (!Schema::hasColumn('admins', 'email_verified_at')) {
            Schema::table('admins', function (Blueprint $table) {
                $table->timestamp('email_verified_at')->nullable()->after('email');
            });
        }

        // Backward compatibility: mark all existing users and admins as verified
        // so current accounts are not locked out.
        DB::table('users')
            ->whereNull('email_verified_at')
            ->update(['email_verified_at' => now()]);

        DB::table('admins')
            ->whereNull('email_verified_at')
            ->update(['email_verified_at' => now()]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_verification_otps');

        if (Schema::hasColumn('admins', 'email_verified_at')) {
            Schema::table('admins', function (Blueprint $table) {
                $table->dropColumn('email_verified_at');
            });
        }
    }
};
