<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('smart_lamps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('lamp_key', 60);
            $table->string('name', 100);
            $table->string('room', 60)->default('Indoor');
            $table->unsignedTinyInteger('gpio_pin')->default(2);
            $table->boolean('is_on')->default(false);
            $table->timestampTz('last_toggled_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'lamp_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('smart_lamps');
    }
};
