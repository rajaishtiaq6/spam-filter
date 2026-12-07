<?php

namespace Shaqi\SpamFilter\Forms\Settings;

use Botble\Base\Forms\FieldOptions\NumberFieldOption;
use Botble\Base\Forms\FieldOptions\OnOffFieldOption;
use Botble\Base\Forms\FieldOptions\TextareaFieldOption;
use Botble\Base\Forms\FieldOptions\TextFieldOption;
use Botble\Base\Forms\Fields\NumberField;
use Botble\Base\Forms\Fields\OnOffField;
use Botble\Base\Forms\Fields\TextareaField;
use Botble\Base\Forms\Fields\TextField;
use Botble\Setting\Forms\SettingForm;
use Shaqi\SpamFilter\Http\Requests\Settings\SpamFilterSettingRequest;
use Shaqi\SpamFilter\Support\FormRegistry;
use Shaqi\SpamFilter\Support\Options;
use Shaqi\SpamFilter\Support\SpamWordList;

class SpamFilterSettingForm extends SettingForm
{
    public function setup(): void
    {
        parent::setup();

        $group = (string) request()->route('group', 'general');

        $this
            ->setSectionTitle(trans("plugins/spam-filter::spam-filter.groups.{$group}.title"))
            ->setSectionDescription(trans("plugins/spam-filter::spam-filter.groups.{$group}.description"))
            ->setValidatorClass(SpamFilterSettingRequest::class);

        match ($group) {
            'content' => $this->buildContent(),
            'detection' => $this->buildDetection(),
            'links' => $this->buildLinks(),
            'rate' => $this->buildRate(),
            'progressive' => $this->buildProgressive(),
            'whitelist' => $this->buildWhitelist(),
            'blocklist' => $this->buildBlocklist(),
            'cloudflare' => $this->buildCloudflare(),
            'alerts' => $this->buildAlerts(),
            'stop_forum_spam' => $this->buildStopForumSpam(),
            'abuseipdb' => $this->buildAbuseIpdb(),
            'dnsbl' => $this->buildDnsbl(),
            'logs' => $this->buildLogs(),
            default => $this->buildGeneral(),
        };
    }

    protected function buildGeneral(): static
    {
        $default = Options::bool('spam_filter_filter_all_forms', true);

        $this
            ->addOnOff('spam_filter_enabled', 'enabled', true)
            ->addOnOff('spam_filter_dry_run', 'dry_run', false)
            ->addOnOff('spam_filter_filter_all_forms', 'filter_all_forms', true)
            ->addOnOff('spam_filter_filter_api_requests', 'filter_api_requests', true)
            ->addSubHeading('forms_heading', 'forms_description');

        foreach (FormRegistry::forms() as $form => $title) {
            $this->addFormToggle(
                FormRegistry::settingKey($form),
                $title,
                FormRegistry::enabledForForm($form, $default)
            );
        }

        $this
            ->addSubHeading('other_forms_heading', 'other_forms_description')
            ->addFormToggle(
                'spam_filter_newsletter_enabled',
                trans('plugins/spam-filter::spam-filter.settings.newsletter_enabled'),
                true
            );

        return $this;
    }

    protected function buildContent(): static
    {
        $this
            ->addOnOff('spam_filter_blocked_words_enabled', 'blocked_words_enabled', true)
            ->addOnOff('spam_filter_dry_run_blocked_words_enabled', 'dry_run', false);

        if (
            trim((string) setting('spam_filter_blocked_words')) === ''
            && $this->defaultWords() === ''
        ) {
            $this->add('words_empty_notice', 'html', [
                'html' => '<div class="alert alert-warning mb-3">'
                    .e(trans('plugins/spam-filter::spam-filter.settings.words_empty_notice'))
                    .' <a href="'.route('spam-filter.tools.index').'" class="alert-link">'
                    .e(trans('plugins/spam-filter::spam-filter.settings.words_sync_link'))
                    .'</a></div>',
            ]);
        }

        return $this
            ->addTextarea('spam_filter_blocked_words', 'blocked_words', $this->defaultWords(), 14, 15000)
            ->addOnOff('spam_filter_block_cyrillic', 'block_cyrillic', true)
            ->addOnOff('spam_filter_block_cjk', 'block_cjk', true)
            ->addOnOff('spam_filter_block_arabic', 'block_arabic', true)
            ->addOnOff('spam_filter_block_devanagari', 'block_devanagari', true)
            ->addOnOff('spam_filter_dry_run_disallowed_scripts_enabled', 'dry_run', false)
            ->addOnOff('spam_filter_block_mixed_scripts', 'block_mixed_scripts', true)
            ->addOnOff('spam_filter_dry_run_mixed_scripts_enabled', 'dry_run', false);
    }

    protected function buildDetection(): static
    {
        return $this
            ->addOnOff('spam_filter_url_limit_enabled', 'url_limit_enabled', true)
            ->addOnOff('spam_filter_dry_run_url_limit_enabled', 'dry_run', false)
            ->addNumber('spam_filter_url_limit_max', 'url_limit_max', 0, 0, 100)
            ->addOnOff('spam_filter_duplicate_enabled', 'duplicate_enabled', true)
            ->addOnOff('spam_filter_dry_run_duplicate_enabled', 'dry_run', false)
            ->addNumber('spam_filter_duplicate_window', 'duplicate_window', 10, 1, 1440)
            ->addOnOff('spam_filter_block_disposable_emails', 'block_disposable_emails', true)
            ->addOnOff('spam_filter_dry_run_disposable_email_enabled', 'dry_run', false)
            ->addOnOff('spam_filter_heuristics_enabled', 'heuristics_enabled', true)
            ->addOnOff('spam_filter_dry_run_heuristics_enabled', 'dry_run', false)
            ->addNumber('spam_filter_max_caps_ratio', 'max_caps_ratio', 80, 0, 100)
            ->addNumber('spam_filter_max_repeated_chars', 'max_repeated_chars', 5, 2, 50)
            ->addNumber('spam_filter_max_digits_ratio', 'max_digits_ratio', 50, 0, 100)
            ->addOnOff('spam_filter_block_url_in_name', 'block_url_in_name', true)
            ->addOnOff('spam_filter_regex_enabled', 'regex_enabled', true)
            ->addOnOff('spam_filter_dry_run_regex_enabled', 'dry_run', false)
            ->addTextarea('spam_filter_regex_rules', 'regex_rules', '', 5, 5000);
    }

    protected function buildLinks(): static
    {
        return $this
            ->addOnOff('spam_filter_link_heuristics_enabled', 'link_heuristics_enabled', true)
            ->addOnOff('spam_filter_dry_run_link_heuristics_enabled', 'dry_run', false)
            ->addOnOff('spam_filter_block_url_shorteners', 'block_url_shorteners', true)
            ->addOnOff('spam_filter_block_ip_urls', 'block_ip_urls', true)
            ->addOnOff('spam_filter_block_punycode', 'block_punycode', true)
            ->addOnOff('spam_filter_block_suspicious_tlds', 'block_suspicious_tlds', true)
            ->addOnOff('spam_filter_block_zero_width', 'block_zero_width', true);
    }

    protected function buildRate(): static
    {
        return $this
            ->addOnOff('spam_filter_rate_limit_enabled', 'rate_limit_enabled', true)
            ->addOnOff('spam_filter_dry_run_rate_limit_enabled', 'dry_run', false)
            ->addNumber('spam_filter_rate_per_form_max', 'rate_per_form_max', 1, 1, 1000)
            ->addNumber('spam_filter_rate_per_form_window', 'rate_per_form_window', 10, 1, 1440)
            ->addNumber('spam_filter_rate_global_max', 'rate_global_max', 10, 1, 10000)
            ->addNumber('spam_filter_rate_global_window', 'rate_global_window', 60, 1, 1440)
            ->addNumber('spam_filter_rate_identity_max', 'rate_identity_max', 3, 1, 1000)
            ->addNumber('spam_filter_rate_identity_window', 'rate_identity_window', 60, 1, 1440)
            ->addNumber('spam_filter_member_rate_multiplier', 'member_rate_multiplier', 2, 1, 100);
    }

    protected function buildProgressive(): static
    {
        return $this
            ->addOnOff('spam_filter_progressive_enabled', 'progressive_enabled', true)
            ->addOnOff('spam_filter_dry_run_progressive_enabled', 'dry_run', false)
            ->addNumber('spam_filter_progressive_threshold', 'progressive_threshold', 5, 1, 1000)
            ->addNumber('spam_filter_progressive_ban_minutes', 'progressive_ban_minutes', 60, 1, 10080);
    }

    protected function buildWhitelist(): static
    {
        return $this
            ->addTextarea('spam_filter_whitelist_ips', 'whitelist_ips', '', 4, 5000)
            ->addTextarea('spam_filter_whitelist_emails', 'whitelist_emails', '', 4, 5000)
            ->addTextarea('spam_filter_whitelist_terms', 'whitelist_terms', '', 4, 15000);
    }

    protected function buildBlocklist(): static
    {
        return $this
            ->addOnOff('spam_filter_ip_blocklist_enabled', 'ip_blocklist_enabled', true)
            ->addOnOff('spam_filter_dry_run_ip_blocklist_enabled', 'dry_run', false)
            ->addTextarea('spam_filter_blocked_ips', 'blocked_ips', '', 4, 5000);
    }

    protected function buildCloudflare(): static
    {
        return $this
            ->addOnOff('spam_filter_cloudflare_enabled', 'cloudflare_enabled', true)
            ->addOnOff('spam_filter_dry_run_cloudflare_enabled', 'dry_run', false)
            ->addOnOff('spam_filter_trust_cloudflare_ip', 'trust_cloudflare_ip', false)
            ->addTextarea('spam_filter_cloudflare_blocked_countries', 'cloudflare_blocked_countries', '', 4, 1000)
            ->addOnOff('spam_filter_cloudflare_block_tor', 'cloudflare_block_tor', true)
            ->addOnOff('spam_filter_cloudflare_block_unknown_country', 'cloudflare_block_unknown_country', true)
            ->addNumber('spam_filter_cloudflare_threat_score', 'cloudflare_threat_score', 0, 0, 100)
            ->addNumber('spam_filter_cloudflare_bot_score', 'cloudflare_bot_score', 0, 0, 100);
    }

    protected function buildAlerts(): static
    {
        return $this
            ->addText('spam_filter_alert_email', 'alert_email', '', 500)
            ->addText('spam_filter_alert_webhook', 'alert_webhook', '', 500)
            ->addText('spam_filter_alert_slack_webhook', 'alert_slack_webhook', '', 500)
            ->addNumber('spam_filter_alert_throttle_minutes', 'alert_throttle_minutes', 60, 1, 1440)
            ->addOnOff('spam_filter_alert_spike_enabled', 'alert_spike_enabled', true)
            ->addNumber('spam_filter_alert_spike_threshold', 'alert_spike_threshold', 20, 1, 10000)
            ->addNumber('spam_filter_alert_spike_window', 'alert_spike_window', 10, 1, 1440)
            ->addNumber('spam_filter_alert_spike_cooldown', 'alert_spike_cooldown', 60, 1, 10080);
    }

    protected function buildStopForumSpam(): static
    {
        return $this
            ->addOnOff('spam_filter_stop_forum_spam_enabled', 'stop_forum_spam_enabled', true)
            ->addOnOff('spam_filter_dry_run_stop_forum_spam_enabled', 'dry_run', false)
            ->addOnOff('spam_filter_stop_forum_spam_check_email', 'stop_forum_spam_check_email', true)
            ->addOnOff('spam_filter_stop_forum_spam_check_username', 'stop_forum_spam_check_username', true)
            ->addOnOff('spam_filter_stop_forum_spam_fail_open', 'stop_forum_spam_fail_open', true)
            ->addNumber('spam_filter_stop_forum_spam_cache_ttl', 'stop_forum_spam_cache_ttl', 1440, 1, 10080);
    }

    protected function buildAbuseIpdb(): static
    {
        return $this
            ->addOnOff('spam_filter_abuseipdb_enabled', 'abuseipdb_enabled', true)
            ->addOnOff('spam_filter_dry_run_abuseipdb_enabled', 'dry_run', false)
            ->addText('spam_filter_abuseipdb_api_key', 'abuseipdb_api_key', '', 200)
            ->addNumber('spam_filter_abuseipdb_threshold', 'abuseipdb_threshold', 75, 0, 100)
            ->addNumber('spam_filter_abuseipdb_max_age_days', 'abuseipdb_max_age_days', 90, 1, 365)
            ->addNumber('spam_filter_abuseipdb_cache_ttl', 'abuseipdb_cache_ttl', 1440, 1, 10080)
            ->addOnOff('spam_filter_abuseipdb_fail_open', 'abuseipdb_fail_open', true);
    }

    protected function buildDnsbl(): static
    {
        return $this
            ->addOnOff('spam_filter_dnsbl_enabled', 'dnsbl_enabled', true)
            ->addOnOff('spam_filter_dry_run_dnsbl_enabled', 'dry_run', false)
            ->addOnOff('spam_filter_dnsbl_spamcop', 'dnsbl_spamcop', true)
            ->addOnOff('spam_filter_dnsbl_uceprotect', 'dnsbl_uceprotect', true)
            ->addOnOff('spam_filter_dnsbl_psbl', 'dnsbl_psbl', true)
            ->addOnOff('spam_filter_dnsbl_spamhaus', 'dnsbl_spamhaus', true)
            ->addNumber('spam_filter_dnsbl_cache_ttl', 'dnsbl_cache_ttl', 360, 1, 10080);
    }

    protected function buildLogs(): static
    {
        return $this
            ->addOnOff('spam_filter_log_payload', 'log_payload', false)
            ->addNumber('spam_filter_log_retention_days', 'log_retention_days', 30, 0, 3650);
    }

    protected function addSubHeading(string $titleKey, string $descriptionKey): static
    {
        return $this->add('subheading_'.$titleKey, 'html', [
            'html' => '<div class="mt-5 mb-3 pb-2 border-bottom"><h3 class="mb-1">'.e(trans("plugins/spam-filter::spam-filter.settings.{$titleKey}")).'</h3><p class="text-muted mb-0">'.e(trans("plugins/spam-filter::spam-filter.settings.{$descriptionKey}")).'</p></div>',
        ]);
    }

    protected function addFormToggle(string $name, string $label, bool $value): static
    {
        return $this->add(
            $name,
            OnOffField::class,
            OnOffFieldOption::make()
                ->label($label)
                ->value($value ? '1' : '0')
                ->helperText(trans('plugins/spam-filter::spam-filter.settings.forms_toggle_helper'))
                ->toArray()
        );
    }

    protected function addOnOff(string $name, string $labelKey, bool $default): static
    {
        return $this->add(
            $name,
            OnOffField::class,
            OnOffFieldOption::make()
                ->label(trans("plugins/spam-filter::spam-filter.settings.{$labelKey}"))
                ->value(Options::bool($name, $default) ? '1' : '0')
                ->helperText(trans("plugins/spam-filter::spam-filter.settings.{$labelKey}_helper"))
                ->toArray()
        );
    }

    protected function addNumber(string $name, string $labelKey, int $default, int $min, int $max): static
    {
        return $this->add(
            $name,
            NumberField::class,
            NumberFieldOption::make()
                ->label(trans("plugins/spam-filter::spam-filter.settings.{$labelKey}"))
                ->value(Options::int($name, $default))
                ->min($min)
                ->max($max)
                ->helperText(trans("plugins/spam-filter::spam-filter.settings.{$labelKey}_helper"))
                ->toArray()
        );
    }

    protected function addTextarea(string $name, string $labelKey, string $default = '', int $rows = 5, int $max = 15000): static
    {
        return $this->add(
            $name,
            TextareaField::class,
            TextareaFieldOption::make()
                ->label(trans("plugins/spam-filter::spam-filter.settings.{$labelKey}"))
                ->value((string) setting($name, $default))
                ->rows($rows)
                ->maxLength($max)
                ->helperText(trans("plugins/spam-filter::spam-filter.settings.{$labelKey}_helper"))
                ->toArray()
        );
    }

    protected function addText(string $name, string $labelKey, string $default = '', int $max = 500): static
    {
        return $this->add(
            $name,
            TextField::class,
            TextFieldOption::make()
                ->label(trans("plugins/spam-filter::spam-filter.settings.{$labelKey}"))
                ->value((string) setting($name, $default))
                ->maxLength($max)
                ->helperText(trans("plugins/spam-filter::spam-filter.settings.{$labelKey}_helper"))
                ->toArray()
        );
    }

    protected function defaultWords(): string
    {
        $saved = setting('spam_filter_blocked_words');

        if ($saved !== null) {
            return (string) $saved;
        }

        $terms = SpamWordList::fromFile();

        if ($terms === []) {
            $terms = (array) config('plugins/spam-filter.general.fallback_words', []);
        }

        return SpamWordList::toText($terms);
    }
}
