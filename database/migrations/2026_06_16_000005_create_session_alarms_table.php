<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_alarms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('infusion_session_id')->constrained('infusion_sessions')->cascadeOnDelete();
            $table->string('alarm_type', 50);
            $table->text('message');
            $table->boolean('is_acknowledged')->default(false);
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamps();

            $table->index(['infusion_session_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_alarms');
    }
};
