<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->restrictOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->boolean('is_hidden')->default(false)->index();
            $table->string('hidden_reason', 255)->nullable();
            $table->timestamps();

            // Satu penilai hanya boleh memberi satu ulasan per pesanan.
            $table->unique(['booking_id', 'reviewer_id'], 'reviews_booking_reviewer_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
