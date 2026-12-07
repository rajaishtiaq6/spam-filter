<?php

namespace Shaqi\SpamFilter\Http\Requests\Settings;

use Botble\Base\Rules\OnOffRule;
use Botble\Support\Http\Requests\Request;
use Shaqi\SpamFilter\Support\FormRegistry;

class SpamFilterSettingRequest extends Request
{
    public function rules(): array
    {
        $group = (string) request()->route('group', 'general');

        return array_intersect_key($this->allRules(), array_flip($this->fieldsForGroup($group)));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function allRules(): array
    {
        $rules = [
            'spam_filter_enabled' => [new OnOffRule],
            'spam_filter_dry_run' => [new OnOffRule],
            'spam_filter_filter_all_forms' => [new OnOffRule],
            'spam_filter_filter_api_requests' => [new OnOffRule],
            'spam_filter_newsletter_enabled' => [new OnOffRule],
            'spam_filter_blocked_words_enabled' => [new OnOffRule],
            'spam_filter_blocked_words' => ['nullable', 'string', 'max:15000'],

            'spam_filter_block_cyrillic' => [new OnOffRule],
            'spam_filter_block_cjk' => [new OnOffRule],
            'spam_filter_block_arabic' => [new OnOffRule],
            'spam_filter_block_devanagari' => [new OnOffRule],
            'spam_filter_block_mixed_scripts' => [new OnOffRule],

            'spam_filter_link_heuristics_enabled' => [new OnOffRule],
            'spam_filter_block_url_shorteners' => [new OnOffRule],
            'spam_filter_block_ip_urls' => [new OnOffRule],
            'spam_filter_block_punycode' => [new OnOffRule],
            'spam_filter_block_suspicious_tlds' => [new OnOffRule],
            'spam_filter_block_zero_width' => [new OnOffRule],

            'spam_filter_url_limit_enabled' => [new OnOffRule],
            'spam_filter_url_limit_max' => ['nullable', 'integer', 'min:0', 'max:100'],

            'spam_filter_duplicate_enabled' => [new OnOffRule],
            'spam_filter_duplicate_window' => ['nullable', 'integer', 'min:1', 'max:1440'],

            'spam_filter_block_disposable_emails' => [new OnOffRule],

            'spam_filter_heuristics_enabled' => [new OnOffRule],
            'spam_filter_max_caps_ratio' => ['nullable', 'integer', 'min:0', 'max:100'],
            'spam_filter_max_repeated_chars' => ['nullable', 'integer', 'min:2', 'max:50'],
            'spam_filter_max_digits_ratio' => ['nullable', 'integer', 'min:0', 'max:100'],
            'spam_filter_block_url_in_name' => [new OnOffRule],

            'spam_filter_regex_enabled' => [new OnOffRule],
            'spam_filter_regex_rules' => ['nullable', 'string', 'max:5000'],

            'spam_filter_whitelist_ips' => ['nullable', 'string', 'max:5000'],
            'spam_filter_whitelist_emails' => ['nullable', 'string', 'max:5000'],
            'spam_filter_whitelist_terms' => ['nullable', 'string', 'max:15000'],
            'spam_filter_ip_blocklist_enabled' => [new OnOffRule],
            'spam_filter_blocked_ips' => ['nullable', 'string', 'max:5000'],
            'spam_filter_rate_limit_enabled' => [new OnOffRule],
            'spam_filter_rate_per_form_max' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'spam_filter_rate_per_form_window' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'spam_filter_rate_global_max' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'spam_filter_rate_global_window' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'spam_filter_rate_identity_max' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'spam_filter_rate_identity_window' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'spam_filter_member_rate_multiplier' => ['nullable', 'integer', 'min:1', 'max:100'],

            'spam_filter_progressive_enabled' => [new OnOffRule],
            'spam_filter_progressive_threshold' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'spam_filter_progressive_ban_minutes' => ['nullable', 'integer', 'min:1', 'max:10080'],

            'spam_filter_alert_email' => ['nullable', 'string', 'max:500'],
            'spam_filter_alert_webhook' => ['nullable', 'url', 'max:500'],
            'spam_filter_alert_slack_webhook' => ['nullable', 'url', 'max:500'],
            'spam_filter_alert_throttle_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'spam_filter_alert_spike_enabled' => [new OnOffRule],
            'spam_filter_alert_spike_threshold' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'spam_filter_alert_spike_window' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'spam_filter_alert_spike_cooldown' => ['nullable', 'integer', 'min:1', 'max:10080'],

            'spam_filter_stop_forum_spam_enabled' => [new OnOffRule],
            'spam_filter_stop_forum_spam_check_email' => [new OnOffRule],
            'spam_filter_stop_forum_spam_check_username' => [new OnOffRule],
            'spam_filter_stop_forum_spam_fail_open' => [new OnOffRule],
            'spam_filter_stop_forum_spam_cache_ttl' => ['nullable', 'integer', 'min:1', 'max:10080'],

            'spam_filter_abuseipdb_enabled' => [new OnOffRule],
            'spam_filter_abuseipdb_api_key' => ['nullable', 'string', 'max:200'],
            'spam_filter_abuseipdb_threshold' => ['nullable', 'integer', 'min:0', 'max:100'],
            'spam_filter_abuseipdb_max_age_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'spam_filter_abuseipdb_cache_ttl' => ['nullable', 'integer', 'min:1', 'max:10080'],
            'spam_filter_abuseipdb_fail_open' => [new OnOffRule],

            'spam_filter_dnsbl_enabled' => [new OnOffRule],
            'spam_filter_dnsbl_spamcop' => [new OnOffRule],
            'spam_filter_dnsbl_uceprotect' => [new OnOffRule],
            'spam_filter_dnsbl_psbl' => [new OnOffRule],
            'spam_filter_dnsbl_spamhaus' => [new OnOffRule],
            'spam_filter_dnsbl_cache_ttl' => ['nullable', 'integer', 'min:1', 'max:10080'],

            'spam_filter_dry_run_blocked_words_enabled' => [new OnOffRule],
            'spam_filter_dry_run_disallowed_scripts_enabled' => [new OnOffRule],
            'spam_filter_dry_run_mixed_scripts_enabled' => [new OnOffRule],
            'spam_filter_dry_run_link_heuristics_enabled' => [new OnOffRule],
            'spam_filter_dry_run_url_limit_enabled' => [new OnOffRule],
            'spam_filter_dry_run_duplicate_enabled' => [new OnOffRule],
            'spam_filter_dry_run_disposable_email_enabled' => [new OnOffRule],
            'spam_filter_dry_run_heuristics_enabled' => [new OnOffRule],
            'spam_filter_dry_run_regex_enabled' => [new OnOffRule],
            'spam_filter_dry_run_rate_limit_enabled' => [new OnOffRule],
            'spam_filter_dry_run_progressive_enabled' => [new OnOffRule],
            'spam_filter_dry_run_ip_blocklist_enabled' => [new OnOffRule],
            'spam_filter_dry_run_stop_forum_spam_enabled' => [new OnOffRule],
            'spam_filter_dry_run_abuseipdb_enabled' => [new OnOffRule],
            'spam_filter_dry_run_dnsbl_enabled' => [new OnOffRule],

            'spam_filter_cloudflare_enabled' => [new OnOffRule],
            'spam_filter_dry_run_cloudflare_enabled' => [new OnOffRule],
            'spam_filter_trust_cloudflare_ip' => [new OnOffRule],
            'spam_filter_cloudflare_blocked_countries' => ['nullable', 'string', 'max:1000'],
            'spam_filter_cloudflare_block_tor' => [new OnOffRule],
            'spam_filter_cloudflare_block_unknown_country' => [new OnOffRule],
            'spam_filter_cloudflare_threat_score' => ['nullable', 'integer', 'min:0', 'max:100'],
            'spam_filter_cloudflare_bot_score' => ['nullable', 'integer', 'min:0', 'max:100'],

            'spam_filter_log_retention_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'spam_filter_log_payload' => [new OnOffRule],
        ];

        $rules['spam_filter_filter_all_forms'] = [new OnOffRule];

        foreach (array_keys(FormRegistry::forms()) as $form) {
            $rules[FormRegistry::settingKey($form)] = [new OnOffRule];
        }

        return $rules;
    }

    /**
     * @return array<int, string>
     */
    protected function fieldsForGroup(string $group): array
    {
        return match ($group) {
            'content' => [
                'spam_filter_blocked_words_enabled',
                'spam_filter_dry_run_blocked_words_enabled',
                'spam_filter_blocked_words',
                'spam_filter_block_cyrillic',
                'spam_filter_block_cjk',
                'spam_filter_block_arabic',
                'spam_filter_block_devanagari',
                'spam_filter_dry_run_disallowed_scripts_enabled',
                'spam_filter_block_mixed_scripts',
                'spam_filter_dry_run_mixed_scripts_enabled',
            ],
            'links' => [
                'spam_filter_link_heuristics_enabled',
                'spam_filter_dry_run_link_heuristics_enabled',
                'spam_filter_block_url_shorteners',
                'spam_filter_block_ip_urls',
                'spam_filter_block_punycode',
                'spam_filter_block_suspicious_tlds',
                'spam_filter_block_zero_width',
            ],
            'detection' => [
                'spam_filter_url_limit_enabled',
                'spam_filter_dry_run_url_limit_enabled',
                'spam_filter_url_limit_max',
                'spam_filter_duplicate_enabled',
                'spam_filter_dry_run_duplicate_enabled',
                'spam_filter_duplicate_window',
                'spam_filter_block_disposable_emails',
                'spam_filter_dry_run_disposable_email_enabled',
                'spam_filter_heuristics_enabled',
                'spam_filter_dry_run_heuristics_enabled',
                'spam_filter_max_caps_ratio',
                'spam_filter_max_repeated_chars',
                'spam_filter_max_digits_ratio',
                'spam_filter_block_url_in_name',
                'spam_filter_regex_enabled',
                'spam_filter_dry_run_regex_enabled',
                'spam_filter_regex_rules',
            ],
            'rate' => [
                'spam_filter_rate_limit_enabled',
                'spam_filter_dry_run_rate_limit_enabled',
                'spam_filter_rate_per_form_max',
                'spam_filter_rate_per_form_window',
                'spam_filter_rate_global_max',
                'spam_filter_rate_global_window',
                'spam_filter_rate_identity_max',
                'spam_filter_rate_identity_window',
                'spam_filter_member_rate_multiplier',
            ],
            'progressive' => [
                'spam_filter_progressive_enabled',
                'spam_filter_dry_run_progressive_enabled',
                'spam_filter_progressive_threshold',
                'spam_filter_progressive_ban_minutes',
            ],
            'whitelist' => [
                'spam_filter_whitelist_ips',
                'spam_filter_whitelist_emails',
                'spam_filter_whitelist_terms',
            ],
            'blocklist' => [
                'spam_filter_ip_blocklist_enabled',
                'spam_filter_dry_run_ip_blocklist_enabled',
                'spam_filter_blocked_ips',
            ],
            'cloudflare' => [
                'spam_filter_cloudflare_enabled',
                'spam_filter_dry_run_cloudflare_enabled',
                'spam_filter_trust_cloudflare_ip',
                'spam_filter_cloudflare_blocked_countries',
                'spam_filter_cloudflare_block_tor',
                'spam_filter_cloudflare_block_unknown_country',
                'spam_filter_cloudflare_threat_score',
                'spam_filter_cloudflare_bot_score',
            ],
            'alerts' => [
                'spam_filter_alert_email',
                'spam_filter_alert_webhook',
                'spam_filter_alert_slack_webhook',
                'spam_filter_alert_throttle_minutes',
                'spam_filter_alert_spike_enabled',
                'spam_filter_alert_spike_threshold',
                'spam_filter_alert_spike_window',
                'spam_filter_alert_spike_cooldown',
            ],
            'stop_forum_spam' => [
                'spam_filter_stop_forum_spam_enabled',
                'spam_filter_dry_run_stop_forum_spam_enabled',
                'spam_filter_stop_forum_spam_check_email',
                'spam_filter_stop_forum_spam_check_username',
                'spam_filter_stop_forum_spam_fail_open',
                'spam_filter_stop_forum_spam_cache_ttl',
            ],
            'abuseipdb' => [
                'spam_filter_abuseipdb_enabled',
                'spam_filter_dry_run_abuseipdb_enabled',
                'spam_filter_abuseipdb_api_key',
                'spam_filter_abuseipdb_threshold',
                'spam_filter_abuseipdb_max_age_days',
                'spam_filter_abuseipdb_cache_ttl',
                'spam_filter_abuseipdb_fail_open',
            ],
            'dnsbl' => [
                'spam_filter_dnsbl_enabled',
                'spam_filter_dry_run_dnsbl_enabled',
                'spam_filter_dnsbl_spamcop',
                'spam_filter_dnsbl_uceprotect',
                'spam_filter_dnsbl_psbl',
                'spam_filter_dnsbl_spamhaus',
                'spam_filter_dnsbl_cache_ttl',
            ],
            'logs' => [
                'spam_filter_log_payload',
                'spam_filter_log_retention_days',
            ],
            default => array_merge(
                [
                    'spam_filter_enabled',
                    'spam_filter_dry_run',
                    'spam_filter_filter_all_forms',
                    'spam_filter_filter_api_requests',
                    'spam_filter_newsletter_enabled',
                ],
                array_map(
                    fn (string $form): string => FormRegistry::settingKey($form),
                    array_keys(FormRegistry::forms())
                )
            ),
        };
    }
}
