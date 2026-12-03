<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_verifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('booking_id')->unique('booking_verifications_booking_unique');
            $table->unsignedBigInteger('passenger_id');
            $table->unsignedBigInteger('driver_id');
            $table->enum('passenger_status', ['pending', 'verified', 'failed', 'expired'])->default('pending');
            $table->enum('driver_status', ['pending', 'verified', 'failed', 'expired'])->default('pending');
            $table->string('verification_code_hash', 255)->nullable();
            $table->timestamp('code_expires_at')->nullable()->index();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->timestamp('passenger_verified_at')->nullable();
            $table->timestamp('driver_verified_at')->nullable();
            $table->timestamp('trip_started_at')->nullable();
            $table->timestamps();

            $table->foreign('booking_id', 'bv_booking_fk')
                ->references('id')->on('bookings')->restrictOnDelete();
            $table->foreign('passenger_id', 'bv_passenger_fk')
                ->references('id')->on('users')->restrictOnDelete();
            $table->foreign('driver_id', 'bv_driver_fk')
                ->references('id')->on('drivers')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_verifications');
    }
};
