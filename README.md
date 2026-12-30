# Update Advisor for WordPress

Know what a plugin update changes **before** you click Update.

Update Advisor reads the public changelog of every plugin waiting to update and tells you, in plain words, what changes, whether it fixes a security issue and how risky it is. With an optional Anthropic API key, Claude explains each update in two or three sentences and lists what to check afterwards.

Built for site owners who keep putting updates off, and for agencies and freelancers who look after many sites on a care plan.

## What you see

Under **Dashboard > Update Advisor**, one card per waiting update:

- **Risk:** low, medium or high, with the reasons in plain words.
- **Security fix:** flagged when the changelog mentions one, so you update those first.
- **Requirements:** a warning when the new version needs a newer PHP or WordPress than the site runs, or hasn't been tested with your WordPress version.
- **Changelog lines to look at:** removals, renamed settings, database changes, rewrites and new requirements, pulled out of every release since your version.
- **Full changelog** for the versions you are skipping, not the whole history.
- **Explain with Claude** (optional): a short summary, the risk, what could break, and up to four things to check after updating.

The Updates and Plugins screens show a link to the advisor whenever updates are waiting, and an optional weekly email lists them with their risk.

## How the risk is judged

Without AI, the plugin uses clear rules:

| Signal | Effect |
|---|---|
| Major version change (2.x to 3.x) | Raises the risk |
| Changelog mentions removals, deprecations, renamed settings, migrations, database or schema changes, new minimum versions | Raises the risk |
| Rewrites, redesigns, new editors or dashboards | Raises it a little |
| More than five releases skipped | Raises it a little |
| Needs a newer PHP or WordPress than the site runs | High risk |
| Not tested with your WordPress version | Raises it a little |
| Security, vulnerability, XSS, CSRF, SQL injection or CVE fixes | Flagged as a security fix |

A changelog is the author's own description of the release. Vague changelogs give vague answers, and no tool can promise an update is safe, so keep backups and test big updates on a staging site.

## Claude summaries (optional)

1. Create an API key in the [Claude Console](https://platform.claude.com/).
2. Add it under **Settings** on the Update Advisor page, or put this in `wp-config.php`:

   ```php
   define( 'WPUA_ANTHROPIC_API_KEY', 'sk-ant-...' );
   ```

3. Pick a model. Claude Opus 5.6 gives the best answers, Claude Haiku 5.5 costs the least.

Only the plugin name, the two version numbers, your WordPress and PHP versions, whether WooCommerce is active, and the public changelog are sent. No content, users or settings from your site. Summaries are cached for a week per plugin and version, so each update is explained once. Requests are billed to your Anthropic account. Some newer models need 30-day data retention on the account; if yours uses zero data retention and requests are refused, pick another model.

The changelog is treated as untrusted text: Claude is told never to follow instructions inside it, the answer must match a fixed JSON format, and every field is sanitized before it is shown.

## Requirements

WordPress 6.4 or newer and PHP 7.4 or newer. Changelogs come from WordPress.org, so plugins sold elsewhere show "No public changelog" unless you add one with the `wpua_changelog_html` filter.

## Install

1. Download this repository as a zip, or copy the `update-advisor` folder into `wp-content/plugins/`.
2. Activate **Update Advisor**.
3. Open **Dashboard > Update Advisor**.

## For developers

| Hook | Use |
|---|---|
| `wpua_pending_updates` | The list of waiting updates. |
| `wpua_changelog_html` | Supply or change a plugin's changelog, for example for a premium plugin with its own update server. |
| `wpua_signals` | The regular expressions for security, breaking and big changes. |
| `wpua_models` | The models offered in the settings. |

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

## Author

Built by [Tanveer Jafri](https://tanveerjafri.com), WordPress and WooCommerce developer and plugin author, who also looks after sites on monthly care plans. [Get in touch](https://tanveerjafri.com/contact/).
