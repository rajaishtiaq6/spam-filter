<?php

namespace Shaqi\SpamFilter\Tests;

use Shaqi\SpamFilter\Models\SpamBlockLog;

class LogDetailsTest extends TestCase
{
    public function test_details_page_renders_the_submitted_fields(): void
    {
        $log = $this->makeLog([
            'name' => 'Lead Name',
            'email' => 'lead@example.com',
            'phone' => '+123456789',
            'content' => 'Need a painting quote',
        ]);

        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('spam-filter.logs.show', $log))
            ->assertOk()
            ->assertSee('Lead Name')
            ->assertSee('lead@example.com')
            ->assertSee('Need a painting quote');
    }

    public function test_details_page_reports_when_no_payload_was_stored(): void
    {
        $log = $this->makeLog(null);

        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('spam-filter.logs.show', $log))
            ->assertOk()
            ->assertSee(trans('plugins/spam-filter::spam-filter.logs.no_payload'));
    }

    protected function makeLog(?array $payload): SpamBlockLog
    {
        return SpamBlockLog::query()->create([
            'rule' => 'blocked_words',
            'dry_run' => false,
            'route_name' => 'public.send.contact',
            'path' => '/contact/send',
            'method' => 'POST',
            'field' => 'content',
            'matched_term' => 'viagra',
            'ip' => '8.8.8.8',
            'user_agent' => 'Test UA',
            'payload' => $payload,
        ]);
    }
}
