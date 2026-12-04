<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('sensor_readings', function (Blueprint $table) {
            $table->id(); $table->string('device_key', 80)->default('esp32-main')->index();
            $table->decimal('temperature_c', 6, 2)->nullable(); $table->decimal('air_humidity', 6, 2)->nullable();
            $table->integer('soil_raw')->nullable(); $table->decimal('soil_percent', 6, 2)->nullable();
            $table->integer('light_raw')->nullable(); $table->decimal('light_percent', 6, 2)->nullable(); $table->decimal('distance_cm', 7, 2)->nullable();
            $table->boolean('door_open')->nullable(); $table->boolean('motion_detected')->nullable(); $table->boolean('pump_on')->nullable();
            $table->string('watering_mode', 20)->nullable(); $table->integer('wifi_rssi')->nullable(); $table->jsonb('payload')->nullable();
            $table->timestampTz('recorded_at')->index(); $table->timestamps();
        });
        Schema::create('device_commands', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); $table->string('device_key', 80)->default('esp32-main');
            $table->string('action', 100); $table->string('value')->nullable(); $table->jsonb('payload')->nullable(); $table->string('status', 24)->default('queued')->index();
            $table->uuid('request_id')->unique(); $table->text('error_message')->nullable(); $table->timestampTz('published_at')->nullable(); $table->timestamps();
        });
        Schema::create('device_logs', function (Blueprint $table) {
            $table->id(); $table->string('device_key', 80)->default('esp32-main')->index(); $table->string('level', 20)->index();
            $table->string('module', 80)->nullable(); $table->string('code', 80)->index(); $table->text('message'); $table->text('suggestion')->nullable();
            $table->jsonb('context')->nullable(); $table->timestampTz('occurred_at')->index(); $table->timestamps();
        });
        Schema::create('automation_rules', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->constrained()->cascadeOnDelete(); $table->string('rule_key', 80); $table->string('name', 120); $table->text('description')->nullable();
            $table->boolean('enabled')->default(true); $table->jsonb('config')->nullable(); $table->timestamps(); $table->unique(['user_id','rule_key']);
        });
    }
    public function down(): void { Schema::dropIfExists('automation_rules'); Schema::dropIfExists('device_logs'); Schema::dropIfExists('device_commands'); Schema::dropIfExists('sensor_readings'); }
};