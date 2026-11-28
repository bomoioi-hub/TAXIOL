<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driver_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_id')->constrained('drivers')->cascadeOnDelete();
            $table->enum('status', ['online', 'offline']);
            $table->timestamp('changed_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_status_logs');
    }
};
