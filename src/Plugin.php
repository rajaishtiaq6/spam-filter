<?php

namespace Shaqi\SpamFilter;

use Botble\PluginManagement\Abstracts\PluginOperationAbstract;
use Botble\Setting\Facades\Setting;
use Botble\Setting\Models\Setting as SettingModel;
use Illuminate\Support\Facades\Schema;
use Shaqi\SpamFilter\Support\WordListSync;
use Throwable;

class Plugin extends PluginOperationAbstract
{
    public static function activate(): void
    {
        // The activation service calls activate() before activated(); running the
        // sync in both places covers fresh installs and the class_exists edge in
        // the plugin service.
        try {
            WordListSync::sync();
        } catch (Throwable) {
            // The settings table may not exist yet during installation.
        }
    }

    public static function activated(): void
    {
        try {
            WordListSync::sync();
        } catch (Throwable) {
            // Never break activation because the word list could not be synced.
        }

        $defaults = [
            'spam_filter_enabled' => '1',
            'spam_filter_dry_run' => '0',
            'spam_filter_filter_all_forms' => '1',
            'spam_filter_filter_api_requests' => '1',
            'spam_filter_newsletter_enabled' => '1',
            'spam_filter_blocked_words_enabled' => '1',
            'spam_filter_regex_enabled' => '1',
            'spam_filter_ip_blocklist_enabled' => '1',
            'spam_filter_dry_run_blocked_words_enabled' => '0',
            'spam_filter_dry_run_disallowed_scripts_enabled' => '0',
            'spam_filter_dry_run_url_limit_enabled' => '0',
            'spam_filter_dry_run_duplicate_enabled' => '0',
            'spam_filter_dry_run_disposable_email_enabled' => '0',
            'spam_filter_dry_run_heuristics_enabled' => '0',
            'spam_filter_dry_run_regex_enabled' => '0',
            'spam_filter_dry_run_rate_limit_enabled' => '0',
            'spam_filter_dry_run_progressive_enabled' => '0',
            'spam_filter_dry_run_ip_blocklist_enabled' => '0',
            'spam_filter_dry_run_stop_forum_spam_enabled' => '0',
            'spam_filter_cloudflare_enabled' => '1',
            'spam_filter_dry_run_cloudflare_enabled' => '0',
            // Kept off globally: trusting CF-Connecting-IP on an origin that is
            // directly reachable would let anyone spoof their IP. Enable only
            // on sites whose origin accepts traffic solely from Cloudflare.
            'spam_filter_trust_cloudflare_ip' => '0',
            'spam_filter_cloudflare_blocked_countries' => '',
            'spam_filter_cloudflare_block_tor' => '1',
            'spam_filter_cloudflare_block_unknown_country' => '1',
            'spam_filter_cloudflare_threat_score' => '0',
            'spam_filter_cloudflare_bot_score' => '0',
            'spam_filter_rate_limit_enabled' => '1',
            'spam_filter_rate_per_form_max' => '1',
            'spam_filter_rate_per_form_window' => '10',
            'spam_filter_rate_global_max' => '10',
            'spam_filter_rate_global_window' => '60',
            'spam_filter_rate_identity_max' => '3',
            'spam_filter_rate_identity_window' => '60',
            'spam_filter_member_rate_multiplier' => '2',
            'spam_filter_block_cyrillic' => '1',
            'spam_filter_block_cjk' => '1',
            'spam_filter_block_arabic' => '1',
            'spam_filter_block_devanagari' => '1',
            'spam_filter_block_mixed_scripts' => '1',
            'spam_filter_dry_run_mixed_scripts_enabled' => '0',
            'spam_filter_link_heuristics_enabled' => '1',
            'spam_filter_dry_run_link_heuristics_enabled' => '0',
            'spam_filter_block_url_shorteners' => '1',
            'spam_filter_block_ip_urls' => '1',
            'spam_filter_block_punycode' => '1',
            'spam_filter_block_suspicious_tlds' => '1',
            'spam_filter_block_zero_width' => '1',
            'spam_filter_url_limit_enabled' => '1',
            'spam_filter_url_limit_max' => '0',
            'spam_filter_duplicate_enabled' => '1',
            'spam_filter_duplicate_window' => '10',
            'spam_filter_block_disposable_emails' => '1',
            'spam_filter_heuristics_enabled' => '1',
            'spam_filter_max_caps_ratio' => '80',
            'spam_filter_max_repeated_chars' => '5',
            'spam_filter_max_digits_ratio' => '50',
            'spam_filter_block_url_in_name' => '1',
            'spam_filter_regex_rules' => '',
            'spam_filter_whitelist_ips' => '',
            'spam_filter_whitelist_emails' => '',
            'spam_filter_whitelist_terms' => '',
            'spam_filter_blocked_ips' => '',
            'spam_filter_progressive_enabled' => '1',
            'spam_filter_progressive_threshold' => '5',
            'spam_filter_progressive_ban_minutes' => '60',
            'spam_filter_alert_email' => '',
            'spam_filter_alert_webhook' => '',
            'spam_filter_alert_slack_webhook' => '',
            'spam_filter_alert_throttle_minutes' => '60',
            'spam_filter_alert_spike_enabled' => '1',
            'spam_filter_alert_spike_threshold' => '20',
            'spam_filter_alert_spike_window' => '10',
            'spam_filter_alert_spike_cooldown' => '60',
            'spam_filter_stop_forum_spam_enabled' => '1',
            'spam_filter_stop_forum_spam_check_email' => '1',
            'spam_filter_stop_forum_spam_check_username' => '1',
            'spam_filter_stop_forum_spam_fail_open' => '1',
            'spam_filter_stop_forum_spam_cache_ttl' => '1440',
            'spam_filter_abuseipdb_enabled' => '1',
            'spam_filter_dry_run_abuseipdb_enabled' => '0',
            'spam_filter_abuseipdb_api_key' => '',
            'spam_filter_abuseipdb_threshold' => '75',
            'spam_filter_abuseipdb_max_age_days' => '90',
            'spam_filter_abuseipdb_cache_ttl' => '1440',
            'spam_filter_abuseipdb_fail_open' => '1',
            'spam_filter_dnsbl_enabled' => '1',
            'spam_filter_dry_run_dnsbl_enabled' => '0',
            'spam_filter_dnsbl_spamcop' => '1',
            'spam_filter_dnsbl_uceprotect' => '1',
            'spam_filter_dnsbl_psbl' => '1',
            'spam_filter_dnsbl_spamhaus' => '1',
            'spam_filter_dnsbl_cache_ttl' => '360',
            'spam_filter_log_retention_days' => '30',
            'spam_filter_log_payload' => '0',
        ];

        foreach ($defaults as $key => $value) {
            if (! Setting::has($key)) {
                Setting::set($key, $value);
            }
        }

        Setting::save();
    }

    public static function remove(): void
    {
        Setting::delete([
            'spam_filter_enabled',
            'spam_filter_blocked_words',
            'spam_filter_blocked_words_enabled',
            'spam_filter_regex_enabled',
            'spam_filter_ip_blocklist_enabled',
            'spam_filter_dry_run',
            'spam_filter_filter_all_forms',
            'spam_filter_filter_api_requests',
            'spam_filter_newsletter_enabled',
            'spam_filter_form_contact_enabled',
            'spam_filter_form_newsletter_enabled',
            'spam_filter_form_comments_enabled',
            'spam_filter_rate_limit_enabled',
            'spam_filter_rate_per_form_max',
            'spam_filter_rate_per_form_window',
            'spam_filter_rate_global_max',
            'spam_filter_rate_global_window',
            'spam_filter_rate_identity_max',
            'spam_filter_rate_identity_window',
            'spam_filter_member_rate_multiplier',
            'spam_filter_block_cyrillic',
            'spam_filter_block_cjk',
            'spam_filter_block_arabic',
            'spam_filter_block_devanagari',
            'spam_filter_block_mixed_scripts',
            'spam_filter_link_heuristics_enabled',
            'spam_filter_block_url_shorteners',
            'spam_filter_block_ip_urls',
            'spam_filter_block_punycode',
            'spam_filter_block_suspicious_tlds',
            'spam_filter_block_zero_width',
            'spam_filter_url_limit_enabled',
            'spam_filter_url_limit_max',
            'spam_filter_duplicate_enabled',
            'spam_filter_duplicate_window',
            'spam_filter_block_disposable_emails',
            'spam_filter_heuristics_enabled',
            'spam_filter_max_caps_ratio',
            'spam_filter_max_repeated_chars',
            'spam_filter_max_digits_ratio',
            'spam_filter_block_url_in_name',
            'spam_filter_regex_rules',
            'spam_filter_whitelist_ips',
            'spam_filter_whitelist_emails',
            'spam_filter_whitelist_terms',
            'spam_filter_blocked_ips',
            'spam_filter_trust_cloudflare_ip',
            'spam_filter_cloudflare_blocked_countries',
            'spam_filter_cloudflare_block_tor',
            'spam_filter_cloudflare_block_unknown_country',
            'spam_filter_cloudflare_threat_score',
            'spam_filter_cloudflare_bot_score',
            'spam_filter_disabled_forms',
            'spam_filter_disabled_rules',
            'spam_filter_progressive_enabled',
            'spam_filter_progressive_threshold',
            'spam_filter_progressive_ban_minutes',
            'spam_filter_alert_email',
            'spam_filter_alert_webhook',
            'spam_filter_alert_slack_webhook',
            'spam_filter_alert_throttle_minutes',
            'spam_filter_alert_spike_enabled',
            'spam_filter_alert_spike_threshold',
            'spam_filter_alert_spike_window',
            'spam_filter_alert_spike_cooldown',
            'spam_filter_stop_forum_spam_enabled',
            'spam_filter_stop_forum_spam_check_email',
            'spam_filter_stop_forum_spam_check_username',
            'spam_filter_stop_forum_spam_fail_open',
            'spam_filter_stop_forum_spam_cache_ttl',
            'spam_filter_abuseipdb_enabled',
            'spam_filter_abuseipdb_api_key',
            'spam_filter_abuseipdb_threshold',
            'spam_filter_abuseipdb_max_age_days',
            'spam_filter_abuseipdb_cache_ttl',
            'spam_filter_abuseipdb_fail_open',
            'spam_filter_dnsbl_enabled',
            'spam_filter_dnsbl_spamcop',
            'spam_filter_dnsbl_uceprotect',
            'spam_filter_dnsbl_psbl',
            'spam_filter_dnsbl_spamhaus',
            'spam_filter_dnsbl_cache_ttl',
            'spam_filter_log_retention_days',
            'spam_filter_log_payload',
        ]);

        SettingModel::query()
            ->where('key', 'like', 'spam_filter_%_enabled')
            ->delete();

        Schema::dropIfExists('spam_filter_logs');
    }
}
