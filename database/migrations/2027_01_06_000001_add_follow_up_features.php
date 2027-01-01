<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('license_activations', function (Blueprint $table) {
            $table->string('instance_secret', 80)->nullable();
            $table->string('panel_version', 40)->nullable();
            $table->json('panel_info')->nullable();
        });

        Schema::table('support_tickets', function (Blueprint $table) {
            $table->string('diagnostic_code', 32)->nullable()->index();
        });

        Schema::create('support_bundles', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->longText('payload');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('panel_notices', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->text('body');
            $table->string('level', 20)->default('info');
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });

        Schema::create('license_activation_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('license_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('activation_id')->nullable();
            $table->string('event', 40);
            $table->string('ip_address', 45)->nullable();
            $table->string('instance_id')->nullable();
            $table->json('details')->nullable();
            $table->timestamps();

            $table->index(['license_id', 'created_at']);
        });

        Schema::create('license_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('license_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40);
            $table->string('period_key', 40);
            $table->timestamp('sent_at');
            $table->timestamps();

            $table->unique(['license_id', 'type', 'period_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('license_notifications');
        Schema::dropIfExists('license_activation_events');
        Schema::dropIfExists('panel_notices');
        Schema::dropIfExists('support_bundles');

        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dropColumn('diagnostic_code');
        });

        Schema::table('license_activations', function (Blueprint $table) {
            $table->dropColumn(['instance_secret', 'panel_version', 'panel_info']);
        });
    }
};
