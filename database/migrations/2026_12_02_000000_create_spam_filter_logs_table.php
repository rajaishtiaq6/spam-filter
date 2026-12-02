<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('spam_filter_logs')) {
            return;
        }

        Schema::create('spam_filter_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('rule', 50)->default('blocked_words');
            $table->string('route_name', 191)->nullable()->index();
            $table->string('path', 2048);
            $table->string('method', 10);
            $table->string('field', 191)->nullable();
            $table->string('matched_term', 191)->nullable();
            $table->string('ip', 45)->nullable()->index();
            $table->text('user_agent')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spam_filter_logs');
    }
};
