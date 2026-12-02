<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('spam_filter_logs')) {
            return;
        }

        Schema::table('spam_filter_logs', function (Blueprint $table): void {
            if (! Schema::hasColumn('spam_filter_logs', 'dry_run')) {
                $table->boolean('dry_run')->default(false)->after('rule');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('spam_filter_logs') || ! Schema::hasColumn('spam_filter_logs', 'dry_run')) {
            return;
        }

        Schema::table('spam_filter_logs', function (Blueprint $table): void {
            $table->dropColumn('dry_run');
        });
    }
};
