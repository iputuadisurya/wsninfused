<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('infusion_session_id')->constrained('infusion_sessions')->cascadeOnDelete();
            $table->foreignId('node_device_id')->constrained('devices')->cascadeOnDelete();
            $table->decimal('drops_per_minute', 10, 2);
            $table->decimal('calculated_volume_ml', 10, 2);
            $table->timestamp('received_at');
            $table->timestamps();

            $table->index(['infusion_session_id', 'received_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_readings');
    }
};
