<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('device_key', 80)->unique();
            $table->string('name', 100)->default('ESP32 Utama');
            $table->string('token_hash', 64)->unique();
            $table->string('token_preview', 24)->nullable();
            $table->timestampTz('last_seen_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'id']);
        });

        Schema::create('device_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('device_key', 80)->default('esp32-main');
            $table->string('name', 100);
            $table->string('target_type', 24)->default('lamp'); // lamp | lamp_all | pump | door
            $table->foreignId('smart_lamp_id')->nullable()->constrained('smart_lamps')->nullOnDelete();
            $table->string('action', 20); // on | off | open | close
            $table->string('run_time', 5); // HH:MM (Asia/Jakarta)
            $table->json('days_of_week')->nullable(); // [1..7] ISO day numbers (1=Mon..7=Sun)
            $table->boolean('enabled')->default(true);
            $table->string('last_triggered_date', 10)->nullable(); // YYYY-MM-DD
            $table->timestamps();

            $table->index(['device_key', 'enabled', 'run_time'], 'idx_schedules_due');
            $table->index(['user_id', 'enabled'], 'idx_schedules_user');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->text('avatar_data')->nullable()->after('avatar');
            $table->string('telegram_chat_id', 64)->nullable()->after('avatar_data');
            $table->boolean('alert_on_error')->default(true)->after('telegram_chat_id');
            $table->boolean('alert_on_offline')->default(false)->after('alert_on_error');
        });

        // Composite indexes for fast free-tier Postgres/MySQL/SQLite queries
        Schema::table('sensor_readings', function (Blueprint $table) {
            $table->index(['device_key', 'recorded_at'], 'idx_readings_device_time');
        });

        Schema::table('device_commands', function (Blueprint $table) {
            $table->index(['device_key', 'status', 'created_at'], 'idx_commands_device_queue');
        });

        Schema::table('device_logs', function (Blueprint $table) {
            $table->index(['device_key', 'resolved_at', 'occurred_at'], 'idx_logs_device_open');
        });
    }

    public function down(): void
    {
        Schema::table('device_logs', function (Blueprint $table) {
            $table->dropIndex('idx_logs_device_open');
        });
        Schema::table('device_commands', function (Blueprint $table) {
            $table->dropIndex('idx_commands_device_queue');
        });
        Schema::table('sensor_readings', function (Blueprint $table) {
            $table->dropIndex('idx_readings_device_time');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['avatar_data', 'telegram_chat_id', 'alert_on_error', 'alert_on_offline']);
        });
        Schema::dropIfExists('device_schedules');
        Schema::dropIfExists('devices');
    }
};
