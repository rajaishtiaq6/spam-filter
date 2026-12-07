<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('spam_filter_logs') || Schema::hasColumn('spam_filter_logs', 'payload')) {
            return;
        }

        Schema::table('spam_filter_logs', function (Blueprint $table): void {
            $table->text('payload')->nullable()->after('user_agent');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('spam_filter_logs') || ! Schema::hasColumn('spam_filter_logs', 'payload')) {
            return;
        }

        Schema::table('spam_filter_logs', function (Blueprint $table): void {
            $table->dropColumn('payload');
        });
    }
};
