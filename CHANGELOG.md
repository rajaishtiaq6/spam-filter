# Changelog

## 1.1.0 - 2026-12-07

### Added

- **Log details:** a Details action on each log row shows the blocked submission. The
  new **Logs → Store submission details** toggle (off by default) captures a truncated
  snapshot of the submitted fields (name, email, phone, content, custom fields) so false
  positives and lost leads can be reviewed. The CSV export includes a Details column.
- **Tools → Word list:** one-click sync/merge of `spam-words.txt` into the saved word
  list, for sites that are already active and therefore do not rerun activation.
- A health check row for the word-list source file (root or bundled data file).

### Fixed

- Word-list seeding is now attempted from both `activate()` and `activated()`, and the
  same merge routine is shared by the command and Tools. Activation adds new file terms
  to an existing list; it does not replace site-specific terms.
- The Content rules page shows a warning with a Tools link when the word list is empty.

## 1.0.1 - 2026-12-07

### Fixed

- Blog/admin slug generation is no longer intercepted. Botble generates slugs with
  `POST ajax/slug/create`, which is not under the admin URL prefix; the spam filter
  treated it as a form submission and, on a rule match (for example StopForumSpam on the
  editor's IP), returned the silent-drop JSON object. The slug field then showed
  `[object Object]`. `ajax/*` and the `slug.create` route are now excluded.
- Activation now merges new terms from `spam-words.txt` into the saved word list instead
  of only seeding when the setting was missing. Site-specific terms are kept.

### Changed

- Stricter default profile: all script checks, disposable email, mixed scripts, URL max
  0, 1 submission per form per 10 minutes, Cloudflare, StopForumSpam, AbuseIPDB and all
  four DNSBL zones enabled. The AbuseIPDB API key and `Trust CF-Connecting-IP` remain
  per-site (the key is never shipped; trust defaults off for safety).
- Added a marketing/SEO cold-outreach section to `spam-words.txt`.

## 1.0.0

- Initial release.
