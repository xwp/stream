=== Stream – Activity Log & Audit Trail ===
Contributors: xwp
Tags: activity log, audit log, event log, user tracking, security
Requires at least: 4.6
Requires PHP: 7.4
Tested up to: 7.1
Stable tag: 4.5.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Real-time activity log and audit log for WordPress. Track every user action — logins, edits, plugin & settings changes — and get alerts.

== Description ==

Stream is a complete activity log and audit trail for your WordPress site: see what changed, who changed it, and when. From plugin activations to post edits, login attempts to new user creation, every user and system action is recorded in an audit log built for debugging, security monitoring, and compliance.

Every logged action is displayed in an activity stream and organized for easy filtering by User, Role, Context, Action or IP address. Admins can highlight entries in the activity log—such as suspicious user activity—to investigate what’s happening in real time. Stream also lets you configure email alerts and webhooks for integrations like Slack and IFTTT, so your team knows the moment something goes wrong.

Stream keeps its own logs healthy too: records are automatically purged on the retention schedule you choose, with batched deletion and orphaned-data cleanup that stay reliable even on very large sites.

Stream is also AI-ready: its abilities are exposed through the WordPress Abilities API and MCP Adapter, so AI assistants and other tools can securely query your site’s activity records.

For advanced users, Stream supports a network view of all activity records on your Multisite, exclude rules to ignore certain kinds of user activity, and a WP-CLI command for querying records.

Stream is free and fully open source — development happens in the open [on GitHub](https://github.com/xwp/stream), maintained by [XWP](https://xwp.co).

With Stream’s powerful activity logging, you’ll have the information you need to responsibly manage your WordPress sites.


= Built-In Tracking Integrations For Popular Plugins: =

 * Advanced Custom Fields
 * bbPress
 * BuddyPress
 * Easy Digital Downloads
 * Gravity Forms
 * Jetpack
 * Two Factor
 * User Switching
 * WooCommerce
 * Yoast SEO

= Built-In Tracking For Core Actions: =

 * WordPress AI Client (WP 7.0+)
 * Posts
 * Pages
 * Custom Post Types
 * Users
 * Themes
 * Plugins
 * Tags
 * Categories
 * Custom Taxonomies
 * Settings
 * Custom Backgrounds
 * Custom Headers
 * Menus
 * Media Library
 * Widgets
 * Comments
 * Theme Editor
 * WordPress Core Updates

= Other Noteworthy Features: =

 * Multisite view of all activity records on a network
 * Limit who can view user activity records by user role
 * Set exclude rules to ignore certain kinds of user activity
 * Live updates of user activity records in the Stream
 * Export your Activity Stream as a CSV or JSON file
 * WP-CLI command for querying records


== Configuration ==

Most of the plugin configuration is available under the "Stream" → "Settings" page in the WordPress dashboard.


= Request IP Address =

The plugin expects the `$_SERVER['REMOTE_ADDR']` variable to contain the verified IP address of the current request. On hosting environments with PHP processing behind reverse proxies or CDNs the actual client IP is passed to PHP through request HTTP headers such as `X-Forwarded-For` and `True-Client-IP` which can't be trusted without an additional layer of validation. Update your server configuration to set the `$_SERVER['REMOTE_ADDR']` variable to the verified client IP address.

As a workaround, you can use the `wp_stream_client_ip_address` filter to adapt the IP address:

`add_filter(
	'wp_stream_client_ip_address',
	function( $client_ip ) {
		// Trust the first IP in the X-Forwarded-For header.
		// ⚠️ Note: This is inherently insecure and can easily be spoofed!
		if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			$forwarded_ips = explode( ',' $_SERVER['HTTP_X_FORWARDED_FOR'] );

			if ( filter_var( $forwarded_ips[0], FILTER_VALIDATE_IP ) ) {
				return $forwarded_ips[0];
			}
		}

		return $client_ip;
	}
);`

⚠️ **WARNING:** The above is an insecure workaround that you should only use when you fully understand what this implies. Relying on any variable with the `HTTP_*` prefix is prone to spoofing and cannot be trusted!


= AI Client (WordPress 7.0+) =

When WordPress 7.0+ provides the AI Client event dispatcher (`WP_AI_Client_Event_Dispatcher`), Stream logs each AI generation as an activity record under **AI Client → Prompts → Generated**. If the dispatcher is not available, the connector registers no hooks and has no effect.

By default, Stream stores metadata for every generation: operation, provider, model, input/thought/output token counts, duration, finish reason, and other extended fields when present. The activity summary shows a one-line preview (for example, `chat via openai/gpt-4o (tokens: 120/0/45) in 842ms`); the three numbers are input, thought, then output. Multiline summaries display only the first line in the list table; open a record to see the full text.

Prompt and response text are **not** logged by default. To opt in, enable **Log Prompt and Response text** under **Stream → Settings → AI Client**. When enabled, prompt and response text are appended to the activity summary (not stored in meta, which is size-limited) and may be forwarded to any configured Stream alerts or webhooks (e.g. Slack, IFTTT). HTML is stripped on insert, so stored and forwarded text is not a byte-for-byte copy of the generation. **Privacy Warning:** This content may include personally identifiable information (PII). Ensure your privacy policy covers AI data collection before enabling. Use the `wp_stream_ai_client_log_prompt` and `wp_stream_ai_client_log_response` filters below to redact or omit text before it is stored.

Developers can filter stored text when the setting is enabled:

* `wp_stream_ai_client_log_prompt` — filter prompt text before it is stored; return an empty string to omit it.
* `wp_stream_ai_client_log_response` — filter response text before it is stored; return an empty string to omit it.


== Known Issues ==

 * We have temporarily disabled the data removal feature through plugin uninstallation, starting with version 3.9.3. We identified a few edge cases that did not behave as expected and we decided that a temporary removal is preferable at this time for such an impactful and irreversible operation. Our team is actively working on refining this feature to ensure it performs optimally and securely. We plan to reintroduce it in a future update with enhanced safeguards.


== Frequently Asked Questions ==

= How do I use a custom translation? =

Stream no longer ships translation files inside the plugin. WordPress loads translations from language packs installed in `wp-content/languages/plugins/` (for example `stream-fr_FR.mo`). Files in that directory survive plugin updates.

To override a language pack, place your compiled `stream-{locale}.mo` in `wp-content/languages/plugins/`. To load a file from another location, use the [`load_textdomain_mofile`](https://developer.wordpress.org/reference/hooks/load_textdomain_mofile/) filter.

Contributions belong on [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/stream/).


== Contribute ==

There are several ways you can get involved to help make Stream better:

1. **Report Bugs:** If you find a bug, error or other problem, please report it! You can do this by [creating a new topic](https://wordpress.org/support/plugin/stream) in the plugin forum. Once a developer can verify the bug by reproducing it, they will create an official bug report in GitHub where the bug will be worked on.

2. **Translate into Your Language:** Use the official plugin translation tool to [translate Stream into your language](https://translate.wordpress.org/projects/wp-plugins/stream/).

3. **Suggest New Features:** Have an awesome idea? Please share it! Simply [create a new topic](https://wordpress.org/support/plugin/stream) in the plugin forum to express your thoughts on why the feature should be included and get a discussion going around your idea.

4. **Issue Pull Requests:** If you're a developer, the easiest way to get involved is to help out on [issues already reported](https://github.com/x-team/wp-stream/issues) in GitHub. Be sure to check out the [contributing guide](https://github.com/x-team/wp-stream/blob/master/contributing.md) for developers.

Thank you for wanting to make Stream better for everyone!

[View contributors here.](https://github.com/xwp/stream/graphs/contributors)


== Screenshots ==

1. Every logged-in user action is displayed in an activity stream and organized for easy filtering and searching.
2. Enable live updates in Screen Options to watch your site activity appear in near real-time.
3. Create rules for excluding certain kinds of records from appearing in Stream.


== Upgrade Notice ==

= 4.5.2 =

Security fix: guest comments are no longer recorded as a registered user when they use that user's email address. Also fixes the records screen date filters on sites with a manual UTC offset.

= 4.5.1 =

Fixes a fatal error when BuddyPress components change outside wp-admin. Record summaries on the records screen are now escaped, so custom connectors that put HTML in summaries show that HTML as text.

= 4.5.0 =

Security fix for a stored cross-site scripting vulnerability in the records user filter (CVE-2026-119216). Also note: custom connectors, alert types, alert triggers, and exporters must not redeclare Stream's properties. Assign them in the constructor. See the changelog.

= 4.4.0 =

On multisite, access to the records of another site and changes to network-wide settings now need the `manage_network_options` capability. Stream no longer writes integration credentials, such as API keys and tokens, into option-change records. See the changelog for details.

= 4.0.0 =

Use only `$_SERVER['REMOTE_ADDR']` as the client IP address for event logs without additional support for `X-Forwarded-For` HTTP request header value which could be spoofed. See the changelog for additional details.


== Changelog ==

= 4.5.2 - December 22, 2026 =

Security:

* Attribute comment records only to the user stored on the comment. Guest comments that use a registered user's email address are no longer recorded as that user. Reported by Devin McLaughlin (`n0de1918`).

Bug Fixes:

* Record comments by logged-in users as their own when comments don't require logging in.
* Use the site's manual UTC offset, including offsets with minutes, for the date filters on the records screen.
* Stop a fatal error when a discount name in Easy Digital Downloads contains `%`.
* Stop a PHP warning in the bbPress connector when a reply's topic no longer exists.
* Skip invalid WooCommerce settings pages added by other plugins instead of causing a fatal error.

[View the full release notes on GitHub.](https://github.com/xwp/stream/blob/master/changelog.md#452---december-22-2026)

= 4.5.1 - November 16, 2026 =

Security:

* Escape record summaries on the records screen. Custom connectors that put HTML in record summaries now show that HTML as text.

Bug Fixes:

* Show BuddyPress group and profile field names that contain `%` or `<` as literal text, and stop errors during logging.
* Stop BuddyPress component changes from causing a fatal error outside wp-admin.
* Log new BuddyPress profile fields as created instead of updated.

[View the full release notes on GitHub.](https://github.com/xwp/stream/blob/master/changelog.md#451---november-16-2026)

= 4.5.0 - November 12, 2026 =

Security:

* Fix a stored cross-site scripting vulnerability (CVE-2026-119216) in the records screen user filter. Reported by Mohamed Amgad Khater (`mamgad`) via Wordfence.

Breaking Changes:

* Raise the minimum PHP version from 7.2 to 7.4.
* Custom connectors, alert types, alert triggers, and exporters that redeclare Stream's public properties without matching types now cause a fatal error. Assign the values in the constructor instead, for example `$this->slug = 'my_alert';`, which works with Stream versions before and after 4.5.0.

Enhancements:

* Replace Select2 with native select controls across the admin, with an accessible Ajax user combobox on sites above the preload cap.
* Add an Outgoing Webhook alert and an AI Client connector for WordPress 7.0+.

[View the full release notes on GitHub.](https://github.com/xwp/stream/blob/master/changelog.md#450---november-12-2026)

= 4.4.0 - August 31, 2026 =

Security:

* Keep multisite record reads inside the current site, and make a network capability necessary for changes to network-wide settings.
* Remove integration credentials from option-change records. Secret values now show as `[redacted]`.
* Withhold alert destination credentials, such as Slack webhook URLs, from the `stream/get-alerts` ability.

Bug Fixes:

* Correct a false "SITE IS DISCONNECTED" error from `wp stream query` on a site with no records.
* Correct a fatal error when a Stream capability check runs before `init`.
* Correct a PHP warning for a password reset request that gives an unknown user.

[View the full release notes on GitHub.](https://github.com/xwp/stream/blob/master/changelog.md#440---august-31-2026)

= 4.3.0 - July 18, 2026 =

Enhancements:

* Make Action Scheduler usage optional at runtime: deferred purge / reset work now runs through a scheduler abstraction that defaults to Action Scheduler but can fall back to WP-Cron via the `wp_stream_use_action_scheduler` filter.
* Add the `wp_stream_enable_auto_purge` filter (default `true`) to disable all TTL record auto-purge scheduling regardless of backend.
* Surface a warning on the WP-Cron fallback when a large-table purge or reset is queued.

Bug Fixes:

* Log the WooCommerce order ID instead of the order object in order event records.
* Fix PHP 8.4 deprecation warnings.

[View the full release notes on GitHub.](https://github.com/xwp/stream/blob/master/changelog.md#430---july-18-2026)

= 4.2.2 - July 6, 2026 =

Security:

* Harden authorization for the live update preference: enforce the Stream view capability and always target the current user in the `stream_enable_live_update` AJAX handler so a user can only change their own live update preference.

[View the full release notes on GitHub.](https://github.com/xwp/stream/blob/master/changelog.md#422---july-6-2026)

= 4.2.1 - July 2, 2026 =

Bug Fixes:

* Fix authorization checks for Stream activity access and harden related AJAX, export, and query paths.
* Fix inverted `isset()` check silently ignoring user search input in `get_users()`.
* Create missing database tables when resetting the database.
* Avoid generating rewrite rules for the alerts post type.

[View the full release notes on GitHub.](https://github.com/xwp/stream/blob/master/changelog.md#421---july-2-2026)

= 4.2.0 - May 28, 2026 =

[View the release notes.](https://github.com/xwp/stream/blob/master/changelog.md#420---may-28-2026)

[See the full changelog for all releases.](https://github.com/xwp/stream/blob/master/changelog.md)
