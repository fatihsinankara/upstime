<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('impact', 20)->default('minor');
            $table->string('status', 20)->default('investigating')->index();
            $table->boolean('is_auto')->default(false);
            $table->boolean('is_public')->default(true);
            $table->timestamp('started_at')->index();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('incident_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->text('message');
            $table->timestamps();
        });

        Schema::create('incident_monitor', function (Blueprint $table) {
            $table->foreignId('incident_id')->constrained()->cascadeOnDelete();
            $table->foreignId('monitor_id')->constrained()->cascadeOnDelete();
            $table->primary(['incident_id', 'monitor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incident_monitor');
        Schema::dropIfExists('incident_updates');
        Schema::dropIfExists('incidents');
    }
};
