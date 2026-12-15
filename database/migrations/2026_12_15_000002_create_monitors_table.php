<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('type', 20)->index();

            // Target: URL for http/keyword, host for ping/tcp/ssl.
            $table->string('target', 2048)->nullable();
            $table->unsignedInteger('port')->nullable();

            // HTTP options.
            $table->string('method', 10)->default('GET');
            $table->json('headers')->nullable();
            $table->text('body')->nullable();
            $table->string('expected_status', 50)->default('200-299');
            $table->boolean('verify_ssl')->default(true);
            $table->boolean('follow_redirects')->default(true);

            // Keyword options.
            $table->string('keyword')->nullable();
            $table->string('keyword_mode', 20)->default('contains');

            // Scheduling.
            $table->unsignedInteger('interval_seconds')->default(60);
            $table->unsignedInteger('timeout')->default(10);
            $table->unsignedInteger('retries')->default(2);

            // SSL.
            $table->unsignedInteger('ssl_warn_days')->default(14);
            $table->timestamp('ssl_expires_at')->nullable();

            // Heartbeat (push).
            $table->string('heartbeat_token', 64)->nullable()->unique();
            $table->unsignedInteger('heartbeat_grace')->default(300);
            $table->timestamp('last_heartbeat_at')->nullable();

            // Visibility.
            $table->boolean('is_active')->default(true);
            $table->boolean('is_public')->default(true);
            $table->boolean('notify')->default(true);
            $table->unsignedInteger('sort_order')->default(0);

            // State.
            $table->string('status', 20)->default('pending')->index();
            $table->unsignedInteger('failure_count')->default(0);
            $table->unsignedInteger('last_response_time')->nullable();
            $table->text('last_message')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('next_check_at')->nullable()->index();
            $table->timestamp('last_status_change_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitors');
    }
};
