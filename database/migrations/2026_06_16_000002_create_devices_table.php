<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('serial_number', 100)->unique();
            $table->string('type', 20); // gateway / node
            $table->foreignId('gateway_id')->nullable()->constrained('devices')->nullOnDelete();
            $table->string('status', 20)->default('active'); // active / inactive / maintenance
            $table->string('api_token', 100)->nullable()->unique();
            $table->timestamp('last_ping_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
