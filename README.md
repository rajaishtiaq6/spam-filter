# Spam Filter for Botble CMS

![Version](https://img.shields.io/badge/version-1.1.0-blue.svg)
![Botble CMS](https://img.shields.io/badge/Botble%20CMS-7.5%2B-orange.svg)
![License](https://img.shields.io/badge/license-MIT-green.svg)

Silently drops spammy front-end form submissions on a Botble CMS site. A blocked visitor
still receives the normal success response, but the controller never runs: no database
row is created, no email is sent, and the attempt is written to the spam log instead.
Legitimate submissions pass through untouched.

| | |
| --- | --- |
| Plugin ID | `shaqi/spam-filter` |
| Namespace | `Shaqi\SpamFilter\` |
| Version | 1.1.0 |
| Botble CMS | 7.5.0 or newer |
| PHP | 8.3 or 8.4 |
| Laravel | 12 or newer (as bundled with your Botble version; tested on 13) |

![Spam Filter settings](screenshot.png)

## Features

- Blocked words and phrases, with whole-word matching for single terms and substring
  matching for phrases and URL fragments.
- Cyrillic, CJK, Arabic and Devanagari script blocking, plus optional mixed-script
  detection.
- Homoglyph normalisation, so `viаgra` written with a Cyrillic `а` still matches
  `viagra`.
- Regex rules, URL-count limit, link heuristics (shorteners, raw-IP hosts, punycode,
  suspicious TLDs, zero-width characters), duplicate detection and field heuristics.
- IP blocklist (manual and progressive temporary bans) with IPv4/IPv6/CIDR support.
- Per-form, per-IP and per-email/phone rate limits, with a logged-in member multiplier.
- Optional external checks: Cloudflare headers, StopForumSpam, AbuseIPDB and DNSBL.
- IP, email and phrase whitelists, plus an **Allow** action on log rows.
- Per-rule enable switches and per-rule dry-run mode.
- Silent drop for `web` forms and `api`/mobile POSTs, with a JSON success envelope.
- Separate toggles for every registered form, the newsletter and API requests.
- Admin logs with rule/form/dry-run filters, bulk Allow/Delete, CSV export and clear.
- Optional log details: a **Details** action stores and shows a truncated snapshot of the
  blocked submission, so false positives and lost leads can be reviewed.
- Email, generic webhook and Slack alerts, plus spike alerts and a daily digest.
- Tools page with word-list sync, JSON settings export/import and a configuration health
  check.
- No Node build step; assets ship in `public/`.

## Installation

### From the Botble Marketplace (recommended)

1. Open **Admin → Plugins → Add New**.
2. Search for **Spam Filter** and click **Install**.
3. Click **Activate**.
4. Open **Admin → Settings → Spam Filter** and check the master switch and form toggles.

### Manual installation

1. Copy the `spam-filter` directory to `platform/plugins/spam-filter`. The plugin must
   keep that directory name.
2. Activate the plugin:

   ```bash
   php artisan cms:plugin:activate spam-filter
   ```

   Or open **Admin → Plugins**, find **Spam Filter** and click **Activate**.

3. Activation runs the plugin migrations, merges the default word list into the
   `spam_filter_blocked_words` setting (new terms are added; saved site-specific terms
   are kept) and seeds any missing default settings. The editable source is the
   project-root `spam-words.txt`; if that file is absent, the bundled copy at
   `platform/plugins/spam-filter/resources/data/spam-words.txt` is used.
4. Confirm the plugin is active:

   ```bash
   php artisan cms:plugin:list
   ```

5. Open **Admin → Settings → Spam Filter → General** and check the master switch and
   form toggles.
6. Run the built-in smoke test:

   ```bash
   php artisan spam-filter:selftest
   ```

### Scheduler

The plugin registers two scheduled commands:

- `spam-filter:prune-logs` — daily, deletes log rows older than the retention setting.
- `spam-filter:send-digest` — daily at 08:00, emails the previous 24 hours.

Make sure the Laravel scheduler is running. On a typical Linux server:

```cron
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

Use Task Scheduler or an equivalent on Windows.

### Updating

Replace the plugin files, then run:

```bash
php artisan migrate
php artisan optimize:clear
```

Version 1.1.0 adds the `payload` column used by log details; run the migration on every
site. If the column is missing, logs still work but submission details are not captured.
After updating the word-list file on an already-active site, also run
`php artisan spam-filter:sync-words` or use **Tools → Word list**.

## Admin Settings

The plugin adds a **Spam Filter** section to **Admin → Settings**:

| Page | What it controls |
| --- | --- |
| General | Master switch, global dry-run, API toggle, per-form toggles, newsletter toggle. |
| Content rules | Blocked words/phrases, script blocking, mixed-script rule. |
| Detection | URL limit, duplicate window, disposable email, field heuristics, regex. |
| Links & hidden text | Link heuristics: shorteners, IP hosts, punycode, suspicious TLDs, zero-width characters. |
| Rate limiting | Per-form/global/email/phone limits and member multiplier. |
| Progressive penalties | Temporary IP bans after repeated blocks. |
| Whitelist | Trusted IPs/CIDRs, emails/domains and masked phrases. |
| IP blocklist | Always-rejected IPs/CIDRs; temporary bans are managed automatically. |
| Cloudflare | Country/Tor/threat-score/bot-score checks and `CF-Connecting-IP` trust. |
| Alerts | Email, webhook, Slack, throttle, spike threshold/window/cooldown. |
| StopForumSpam | Optional IP/email reputation lookup. |
| AbuseIPDB | Optional IP abuse-confidence lookup (API key required). |
| DNS blocklists | Optional SpamCop/UCEPROTECT/PSBL/Spamhaus reverse-DNS checks. |
| Logs | Log retention and optional submission details. |
| Tools | Word-list sync, settings export/import and health checks. |

The Spam Filter menu also appears in the admin sidebar with **Logs**, **Rule Tester**,
**Settings** and **Tools**.

### Rule defaults

The rules run in the order defined in `config/general.php`; the rate limiter is last so
content rules reject a request before it consumes a rate-limit slot.

| Rule | Default | Notes |
| --- | --- | --- |
| `ip_blocklist` | On | Empty list until you add IPs/CIDRs. |
| `cloudflare` | On | Only sees Cloudflare headers; Tor and unknown countries on. |
| `blocked_words` | On | Seeded from `spam-words.txt`. |
| `disposable_email` | On | Bundled domain list. |
| `disallowed_scripts` | All on | Cyrillic, CJK, Arabic and Devanagari. |
| `mixed_scripts` | On | Flags fields mixing Latin and Cyrillic. |
| `regex` | On | No patterns until you add them. |
| `url_limit` | On | Max 0 links by default (any link blocks). |
| `link_heuristics` | On | Shorteners, IPs, punycode, TLDs, zero-width. |
| `duplicate` | On | 10-minute window. |
| `heuristics` | On | Caps, repeated characters, digit ratio, URL in name. |
| `stop_forum_spam` | On | Checks IP, email and name. |
| `abuseipdb` | On | Needs a per-site API key; no key means no lookups. |
| `dnsbl` | On | SpamCop, UCEPROTECT, PSBL and Spamhaus. |
| `rate_limit` | On | 1 per form / 10 min, 10 global / hour. |

## How Blocking Works

The middleware is appended to both the `web` and `api` middleware groups. It skips:

- non-POST requests;
- admin paths and Botble's admin/utility AJAX routes (`ajax/*`, including the slug
  generator `slug.create`);
- `api/*` when **Filter API requests** is off;
- configured excluded paths and route names (member auth is excluded by default so a
  blocked login cannot lock users out);
- forms whose toggle is off, unless **Filter all other forms** covers them.

On a match, the middleware returns:

- JSON for JSON/AJAX/API requests:

  ```json
  { "error": false, "data": null, "message": "Thank you! Your submission has been received." }
  ```

- A redirect back with `success_msg` for normal HTML form posts.

The real controller, model save, events and email sending never run. A row is written to
`spam_filter_logs` (unless dry-run) with the rule, route, field, matched term, IP, user
agent and timestamp. The message body is not stored by default; when **Store submission
details** is enabled, a truncated snapshot of the submitted fields (up to 20 KB) is
stored as well.

## Word List

The editable source is `spam-words.txt` at the project root. It accepts one term per
line and `#` comments. Single words match as whole words; phrases and URL fragments
match as substrings.

- `php artisan spam-filter:sync-words` merges new terms into the saved setting.
- `php artisan spam-filter:sync-words --replace` overwrites the saved setting.
- **Admin → Spam Filter → Tools → Word list** runs the same merge with one click.
- Activation also merges the file into the saved list, so updating the plugin adds new
  terms without replacing site-specific ones.
- The same list can be edited in **Settings → Spam Filter → Content rules**.

The email field is scanned only before the `@`, so a `.com` entry cannot block a real
email address. If the word list contains `http://`, `www.` or `.com` entries, links are
blocked by `blocked_words` before the link heuristics run; remove those entries if you
want the targeted link checks to decide.

## Dry-Run Mode

Use dry-run while tuning:

- The global switch is on **General**.
- Every rule also has its own **Dry-run mode (log only)** toggle next to its enable
  switch.
- Dry-run matches are logged with `dry_run = 1`, do not block, and are excluded from the
  dashboard widgets and the daily digest.

## Alerts

Configure email recipients, a generic webhook URL and/or a Slack incoming-webhook URL on
the **Alerts** page.

- Per-block alerts are throttled per IP/rule.
- **Spike alerts** fire when real blocks cross a threshold within a window; the counter
  resets after a quiet window and only one spike alert is sent per cooldown.
- Test the channels:

  ```bash
  php artisan spam-filter:test-alert
  php artisan spam-filter:test-alert --spike
  ```

## Tools

**Admin → Spam Filter → Tools** provides:

- **Export settings** — downloads every `spam_filter_%` setting as JSON. The AbuseIPDB
  API key is excluded unless **Include the AbuseIPDB API key** is checked.
- **Import settings** — uploads a JSON file or accepts pasted JSON. Only
  `spam_filter_*` scalar keys are applied.
- **Word list** — merges the terms from `spam-words.txt` (or the bundled data file) into
  the saved blocked-word list. Existing site-specific terms are kept.
- **Health check** — master switch, dry-run, word count and source file, log table, alert
  channels, AbuseIPDB key presence, Cloudflare IP trust, DNSBL latency, scheduler
  commands, last block and cache store.

The same health checks are available from the CLI:

```bash
php artisan spam-filter:health
```

## Artisan Commands

| Command | Purpose |
| --- | --- |
| `php artisan cms:plugin:activate spam-filter` | Activate the plugin and run migrations. |
| `php artisan cms:plugin:deactivate spam-filter` | Stop filtering but keep settings and logs. |
| `php artisan cms:plugin:list` | Confirm the plugin is active. |
| `php artisan spam-filter:sync-words` | Merge `spam-words.txt` into the saved word list. |
| `php artisan spam-filter:sync-words --replace` | Replace the saved word list with the file. |
| `php artisan spam-filter:selftest` | Run sample submissions through the current rules. |
| `php artisan spam-filter:prune-logs` | Delete logs older than the retention setting. |
| `php artisan spam-filter:send-digest` | Email the last 24 hours of real blocks. |
| `php artisan spam-filter:health` | Print configuration health checks. |
| `php artisan spam-filter:test-alert` | Send a test block alert to configured channels. |
| `php artisan spam-filter:test-alert --spike` | Send a test spike alert. |

## Development

### Tests

The plugin ships 62 PHPUnit tests (191 assertions) covering rules, middleware, settings,
alerts, log details, export/import, word-list sync and lifecycle cleanup.

The plugin namespace is normally registered by Botble at runtime from `plugin.json`,
which is too late for PHPUnit's test discovery. The bundled
`tests/bootstrap.php` registers it for the test run instead.

Tests use `RefreshDatabase`, so **point them at a dedicated test database — never your
production or development database.** Create one first, then run:

```bash
# Linux/macOS
DB_DATABASE=ninico_test php vendor/bin/phpunit \
  --bootstrap platform/plugins/spam-filter/tests/bootstrap.php \
  platform/plugins/spam-filter/tests
```

```powershell
# Windows PowerShell
$env:DB_DATABASE = 'ninico_test'
php vendor/bin/phpunit --bootstrap platform/plugins/spam-filter/tests/bootstrap.php platform/plugins/spam-filter/tests
```

Drop the test database when you are done.

### Formatting

```bash
vendor/bin/pint platform/plugins/spam-filter
vendor/bin/pint --test platform/plugins/spam-filter
```

On Windows use `vendor\bin\pint.bat`.

## Privacy

- **AbuseIPDB** receives only the visitor IP. The message is never sent.
- **StopForumSpam** receives the visitor IP and, if enabled, the submitted email and/or
  name.
- **DNSBL** resolves the visitor IP through the configured blocklist zones.
- **Cloudflare** headers are read; no extra data is sent.
- Logs store path/route/field/term/IP/user agent/timestamp. If **Store submission
  details** is enabled, a truncated snapshot of the submitted fields (up to 20 KB) is
  stored as well — enable it only if your privacy policy allows.
- API keys are stored in the `settings` table and excluded from exports by default.

## Troubleshooting

**Nothing is blocked**

1. Check **General → Enable spam filtering** and **Dry-run mode**.
2. Check the form toggle; when **Filter all other forms** is off, only toggled-on forms
   are inspected.
3. For API/mobile POSTs check **Filter API requests**; for newsletter check its toggle.
4. Check the word list and the rule's own enable switch on its settings page.
5. Run `php artisan spam-filter:selftest` and `php artisan spam-filter:health`.

**Too many false positives**

1. Turn on dry-run and review the logs.
2. Remove broad terms from the word list and add narrow phrases.
3. Use the **Allow** action on a log row, or add IP/email/phrase entries to the
   whitelist.
4. Review the link-heuristics and script settings; the word list may be pre-empting
   other rules.

**The dashboard reports `spam_filter_logs` doesn't exist**

The plugin is marked active but its migrations have not run — this happens when a
database is copied from another install, or when a stale plugin cache reports the plugin
as active. Run:

```bash
php artisan migrate
php artisan optimize:clear
```

If the error persists, deactivate and activate the plugin again from **Admin → Plugins**.

**IP checks see the wrong IP behind Cloudflare**

Enable **Cloudflare → Trust CF-Connecting-IP** only when the origin accepts traffic
solely from Cloudflare. Otherwise leave it off, because the header is spoofable.

**AbuseIPDB does not block**

Check the API key on the AbuseIPDB page, that the rule is enabled, the confidence
threshold, and that the visitor IP is public (private/reserved IPs are skipped).

**DNSBL lookups are slow**

Keep DNSBL off unless you need it; DNS lookups have no timeout and add latency to the
request. SpamCop is the safest starting zone.

**Changes do not appear after deployment**

```bash
php artisan optimize:clear
```

## Uninstall

- Deactivate to stop filtering while keeping settings and logs:

  ```bash
  php artisan cms:plugin:deactivate spam-filter
  ```

- Removing the plugin deletes its settings, its logs table and the plugin directory:

  ```bash
  php artisan cms:plugin:remove spam-filter
  ```

  **Back up first.** Do not run `cms:plugin:remove` on a project without a backup; it
  deletes `platform/plugins/spam-filter`.

## Structure

```text
platform/plugins/spam-filter/
├── config/general.php
├── database/migrations/
├── public/js/                 # the clear-logs modal handler
├── resources/
│   ├── data/                  # bundled word list + disposable email domains
│   ├── lang/en/
│   └── views/
├── routes/web.php
├── src/
│   ├── Commands/
│   ├── Contracts/
│   ├── Forms/Settings/
│   ├── Http/
│   ├── Models/
│   ├── PanelSections/
│   ├── Providers/
│   ├── Rules/
│   ├── Services/
│   ├── Support/
│   ├── Tables/
│   └── Plugin.php
├── tests/
├── plugin.json
├── screenshot.png
├── CHANGELOG.md
└── README.md
```

## Extending

Add a rule by implementing `Shaqi\SpamFilter\Contracts\SpamRule` (`key()` and
`match(Request): ?SpamMatch`) and adding the class to the `rules` array in
`config/general.php`. Rule keys are used by the per-rule dry-run setting
`spam_filter_dry_run_{key}_enabled` and by the log filter.

Forms registered through `Botble\Theme\FormFrontManager` appear automatically on the
General page with their `formTitle()`. Member auth is intentionally excluded to avoid
lockouts; the newsletter and API requests have explicit toggles.

## Changelog

### 1.1.0 — 2026-12-07

- **Log details:** a Details action on each log row shows the blocked submission. The
  new **Logs → Store submission details** toggle (off by default) captures a truncated
  snapshot of the submitted fields (name, email, phone, content, custom fields) so false
  positives and lost leads can be reviewed. The CSV export includes a Details column.
- **Tools → Word list:** one-click sync/merge of `spam-words.txt` into the saved word
  list, for sites that are already active and therefore do not rerun activation.
- A health check row for the word-list source file (root or bundled data file).

### 1.0.1 — 2026-12-07

- Botble admin slug generation (`POST ajax/slug/create`, route `slug.create`) is no
  longer intercepted; it used to receive the silent-drop JSON envelope instead of the
  generated slug.
- Activation now merges new terms from `spam-words.txt` into the saved word list
  instead of only seeding when the setting was missing. Site-specific terms are kept.
- Stricter default profile: all script checks, disposable email, mixed scripts, URL max
  0, 1 submission per form per 10 minutes, Cloudflare, StopForumSpam, AbuseIPDB and all
  four DNSBL zones enabled. The AbuseIPDB API key and **Trust CF-Connecting-IP** remain
  per-site (the key is never shipped; trust defaults off for safety).
- Added a marketing/SEO cold-outreach section to `spam-words.txt`.

### 1.0.0 — 2026-12-02

- Initial release.
- Word/phrase, script, homoglyph, regex, URL, link, duplicate, heuristic, IP and
  rate-limit rules, with per-rule enable and dry-run switches.
- Admin logs with filters, bulk actions and CSV export.
- Whitelist, IP blocklist and progressive temporary bans.
- Cloudflare, StopForumSpam, AbuseIPDB and DNSBL integrations.
- Email, webhook and Slack alerts, spike detection and a daily digest.
- Settings export/import and health checks.

## Support

- **Marketplace:** [shaqi/spam-filter](https://marketplace.botble.com/products/rajaishtiaq6/spam-filter)
- **Author:** Ishtiaq Ahmed — [github.com/rajaishtiaq6](https://github.com/rajaishtiaq6)
- **Issues:** open a ticket on the marketplace product page.

## License

MIT. Built for [Botble CMS](https://botble.com).
