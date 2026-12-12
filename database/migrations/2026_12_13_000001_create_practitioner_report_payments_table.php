<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('practitioner_report_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id')->index();
            $table->unsignedBigInteger('jajman_id')->nullable()->index();
            $table->string('report_type', 40); // kundli, panchang, daily_insights
            $table->unsignedInteger('amount_inr');
            $table->unsignedInteger('amount_paise');
            $table->string('currency', 10)->default('INR');
            $table->string('razorpay_order_id', 100)->unique();
            $table->string('razorpay_payment_id', 100)->nullable()->unique();
            $table->string('razorpay_signature', 255)->nullable();
            $table->string('status', 30)->default('created'); // created, paid, consumed, failed
            $table->unsignedBigInteger('consumed_report_id')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practitioner_report_payments');
    }
};
