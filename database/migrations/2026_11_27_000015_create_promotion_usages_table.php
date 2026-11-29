<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotion_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotion_id')->constrained('promotions')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('booking_id')->unique('promotion_usages_booking_unique')
                ->constrained('bookings')->cascadeOnDelete();
            $table->unsignedInteger('discount_amount');
            $table->timestamps();

            // Satu pengguna hanya boleh memakai satu promo sekali.
            $table->unique(['promotion_id', 'user_id'], 'promotion_usages_promo_user_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_usages');
    }
};
