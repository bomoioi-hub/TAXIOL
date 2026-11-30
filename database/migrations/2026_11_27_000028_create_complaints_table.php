<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('booking_id');
            $table->unsignedBigInteger('reporter_user_id');
            $table->unsignedBigInteger('against_user_id')->nullable();
            $table->enum('category', ['safety', 'fare', 'driver_behaviour', 'vehicle', 'other']);
            $table->text('description');
            $table->enum('status', ['open', 'in_review', 'resolved', 'closed'])->default('open')->index();
            $table->text('resolution_note')->nullable();
            $table->unsignedBigInteger('handled_by_user_id')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->foreign('booking_id', 'complaints_booking_fk')
                ->references('id')->on('bookings')->restrictOnDelete();
            $table->foreign('reporter_user_id', 'complaints_reporter_fk')
                ->references('id')->on('users')->restrictOnDelete();
            $table->foreign('against_user_id', 'complaints_against_fk')
                ->references('id')->on('users')->nullOnDelete();
            $table->foreign('handled_by_user_id', 'complaints_handler_fk')
                ->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaints');
    }
};
