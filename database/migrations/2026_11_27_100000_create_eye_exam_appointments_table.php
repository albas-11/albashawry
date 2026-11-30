<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Appointments made from the standalone /eye-exam page.
 * Brand new table: the old eye_exam_bookings table (product popup) is not touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eye_exam_appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('store_id')->nullable()->constrained()->nullOnDelete();
            $table->string('store_name')->nullable();
            $table->string('exam_type', 30);
            $table->string('customer_name');
            $table->string('customer_phone', 30);
            $table->string('customer_email');
            $table->date('booking_date');
            $table->string('booking_time', 10);
            $table->enum('status', ['pending', 'confirmed', 'done', 'cancelled'])->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['store_id', 'booking_date', 'booking_time']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eye_exam_appointments');
    }
};