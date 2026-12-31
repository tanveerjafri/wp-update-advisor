=== Update Advisor ===
Contributors: tanveerjafri
Tags: updates, changelog, plugin updates, security, maintenance
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Know what a plugin update changes before you click Update: risk, security fixes and breaking changes, read from the changelog.

== Description ==

* A card for each waiting plugin update with a low, medium or high risk and the reasons.
* Security fixes flagged so you update those first.
* Warnings when the new version needs a newer PHP or WordPress.
* The changelog lines that matter: removals, renamed settings, database changes and rewrites.
* Optional plain-English summaries by Claude, with an Anthropic API key.
* Optional weekly email of waiting updates.

This plugin connects to the Anthropic API only when you add an API key and press Explain with Claude. It sends the plugin name, version numbers, your WordPress and PHP versions and the public changelog. Anthropic's terms: https://www.anthropic.com/legal/commercial-terms and privacy policy: https://www.anthropic.com/legal/privacy

== Installation ==

1. Upload the update-advisor folder to /wp-content/plugins/, or install the zip from Plugins > Add New.
2. Activate the plugin.
3. Open Dashboard > Update Advisor.

== Changelog ==

= 1.0.1 =
* Fewer false alarms: changelog lines that describe a fix, such as "Fix: show the minimum PHP version notice", or tidy-ups like "Remove development configuration files" no longer count as breaking changes. Real removals, renames and new minimum versions still do.

= 1.0.0 =
* First release.
