<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('website_visits')) {
            Schema::create('website_visits', function (Blueprint $table) {
                $table->id();
                $table->string('visitor_token', 64)->index();
                $table->string('session_id', 100)->nullable()->index();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
                $table->string('username', 80)->nullable()->index();
                $table->string('user_role', 30)->default('guest')->index();
                $table->string('ip_address', 45)->index();
                $table->string('country', 80)->nullable();
                $table->string('region', 100)->nullable();
                $table->string('city', 100)->nullable();
                $table->string('location_label', 180)->nullable();
                $table->string('page_path', 255)->index();
                $table->string('page_title', 160)->nullable();
                $table->text('full_url')->nullable();
                $table->string('referrer', 255)->nullable();
                $table->string('device_type', 20)->default('desktop');
                $table->string('browser', 50)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->boolean('is_bot')->default(false)->index();
                $table->timestamp('visited_at')->index();
                $table->timestamp('last_seen_at')->nullable()->index();
                $table->unsignedInteger('duration_seconds')->default(0);
                $table->timestamps();

                $table->index(['visited_at', 'user_role'], 'visits_date_role_idx');
                $table->index(['is_bot', 'visited_at'], 'visits_bot_date_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('website_visits');
    }
};
