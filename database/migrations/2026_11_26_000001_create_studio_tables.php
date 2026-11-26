<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->bigInteger('balance_units')->default(0);
            $table->boolean('is_admin')->default(false);
        });
        Schema::create('generations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('request_key');
            $table->string('provider_id')->nullable()->unique();
            $table->string('status')->default('submitting')->index();
            $table->text('prompt');
            $table->string('size');
            $table->string('quality');
            $table->json('reference_images');
            $table->json('pricing');
            $table->bigInteger('estimated_units');
            $table->bigInteger('reserved_units');
            $table->bigInteger('provider_cost_units')->nullable();
            $table->bigInteger('charge_units')->nullable();
            $table->json('usage')->nullable();
            $table->json('rates')->nullable();
            $table->text('image_url')->nullable();
            $table->timestamp('image_expires_at')->nullable();
            $table->string('error_code')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('provider_completed_at')->nullable()->index();
            $table->timestamp('settled_at')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->unsignedInteger('recovery_attempts')->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'request_key']);
        });
        Schema::create('webhook_events', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('type');
            $table->string('provider_id')->nullable();
            $table->timestamp('received_at');
        });
        Schema::create('credit_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('generation_id')->nullable();
            $table->string('kind');
            $table->bigInteger('amount_units');
            $table->string('idempotency_key')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_entries');
        Schema::dropIfExists('webhook_events');
        Schema::dropIfExists('generations');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['balance_units', 'is_admin']));
    }
};
