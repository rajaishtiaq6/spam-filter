<?php

namespace Shaqi\SpamFilter\Tests;

use Illuminate\Support\Facades\Schema;

class SpamFilterBootTest extends TestCase
{
    public function test_plugin_tables_are_migrated(): void
    {
        $this->assertTrue(Schema::hasTable('spam_filter_logs'));
        $this->assertTrue(Schema::hasColumn('spam_filter_logs', 'dry_run'));
        $this->assertTrue(Schema::hasColumn('spam_filter_logs', 'payload'));
    }

    public function test_plugin_provider_and_configuration_are_loaded(): void
    {
        $this->assertTrue(config('plugins.spam-filter.general.enabled'));
        $this->assertIsArray(config('plugins.spam-filter.general.rules'));
        $this->assertGreaterThan(5, count(config('plugins.spam-filter.general.rules')));
    }
}
