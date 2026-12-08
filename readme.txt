=== UseAITools LLMs.txt & GEO Generator ===
Contributors: xiaomo945
Tags: llms.txt, geo, ai-seo, markdown, sitemap
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Zero-bloat /llms.txt generator and GEO readiness settings page for WordPress sites.

== Description ==

Automatically generates a clean Markdown-formatted `/llms.txt` endpoint at your site root using your published WordPress pages and recent posts, helping AI search engines and coding assistants index accurate canonical descriptions.

- Zero external tracking or telemetry
- Customizable site summary, post count limit, and extra Markdown links
- Escaped & sanitized with standard WordPress APIs (`wp_parse_args`, `esc_url`, `esc_html`, `sanitize_textarea_field`)
- Maintained by [UseAITools Studio](https://useaitools.me/tools/) (submit AI tools at [useaitools.me/submit/](https://useaitools.me/submit/))

== Installation ==

1. Upload the `useaitools-llms-txt-geo` folder to `/wp-content/plugins/` or upload the `.zip` via Plugins -> Add New.
2. Activate the plugin and visit `Settings -> LLMs.txt & GEO` (re-saving Permalinks flushes rewrite rules automatically on activation).
3. Verify `https://yoursite.com/llms.txt` returns clean `text/plain` Markdown.

== Changelog ==

= 1.0.0 =
* Initial release with `/llms.txt` rewrite endpoint, admin settings page, and sanitization.
