<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_verification_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('booking_verification_id');
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->enum('actor_role', ['passenger', 'driver', 'system', 'admin']);
            $table->string('action', 60);
            $table->string('verification_status', 20)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['booking_verification_id', 'created_at'], 'bvl_verification_created_index');
            $table->foreign('booking_verification_id', 'bvl_verification_fk')
                ->references('id')->on('booking_verifications')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_verification_logs');
    }
};
