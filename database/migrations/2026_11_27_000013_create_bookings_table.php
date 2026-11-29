<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 20)->unique();
            $table->foreignId('passenger_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('driver_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('category_id')->constrained('vehicle_categories')->restrictOnDelete();
            $table->foreignId('promotion_id')->nullable()->constrained('promotions')->restrictOnDelete();

            $table->enum('schedule_type', ['now', 'schedule', 'daily']);
            $table->timestamp('scheduled_at')->nullable();
            $table->unsignedTinyInteger('rental_days')->nullable();

            $table->string('pickup_address', 255);
            $table->decimal('pickup_lat', 10, 7);
            $table->decimal('pickup_lng', 10, 7);
            $table->string('destination_address', 255);
            $table->decimal('dest_lat', 10, 7);
            $table->decimal('dest_lng', 10, 7);

            $table->decimal('distance_km', 8, 2)->default(0);
            $table->unsignedInteger('duration_min')->default(0);
            $table->decimal('distance_actual_km', 8, 2)->nullable();
            $table->unsignedInteger('duration_actual_min')->nullable();
            $table->boolean('airport')->default(false);

            $table->unsignedInteger('discount_amount')->default(0);
            $table->unsignedInteger('estimated_fare');
            $table->unsignedInteger('final_fare')->nullable();
            $table->json('fare_breakdown')->nullable();
            $table->enum('fare_source', ['estimate', 'actual'])->default('estimate');

            $table->string('status', 30)->index();
            $table->foreignId('cancelled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason', 255)->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index('scheduled_at', 'bookings_scheduled_at_index');
            $table->index(['passenger_id', 'created_at'], 'bookings_passenger_created_index');
            $table->index(['driver_user_id', 'status'], 'bookings_driver_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
