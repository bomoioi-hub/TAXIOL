<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_offers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('booking_id');
            $table->unsignedBigInteger('driver_user_id');
            $table->enum('status', ['offered', 'accepted', 'rejected', 'expired']);
            $table->timestamp('offered_at');
            $table->timestamp('expires_at')->index();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->foreign('booking_id', 'booking_offers_booking_fk')
                ->references('id')->on('bookings')->restrictOnDelete();
            $table->foreign('driver_user_id', 'booking_offers_driver_fk')
                ->references('id')->on('users')->restrictOnDelete();

            $table->unique(['booking_id', 'driver_user_id'], 'booking_offers_booking_driver_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_offers');
    }
};
