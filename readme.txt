=== UseAITools LLMs.txt & GEO Generator ===
Contributors: xiaomo945
Tags: llms.txt, geo, ai-seo, ai-disclosure, robots-txt
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Zero-bloat /llms.txt generator, AI search crawler robots.txt helper, and EU AI Act Article 50 [ai_disclosure] shortcode for WordPress sites.

== Description ==

Automatically generates a clean Markdown-formatted `/llms.txt` endpoint at your site root using your published WordPress pages and recent posts, helping AI search engines and coding assistants index accurate canonical descriptions.

Key Features:

* Spec-compliant `/llms.txt` endpoint (`text/plain; charset=utf-8` with `X-Content-Type-Options: nosniff`)
* Optional `robots.txt` `Allow` rules for `GPTBot`, `OAI-SearchBot`, `ClaudeBot`, `Claude-SearchBot`, and `PerplexityBot`
* Built-in EU AI Act Article 50 `[ai_disclosure]` transparency shortcode & machine-readable provenance `<meta>` tags
* Strictly sanitized & escaped with WordPress core APIs (`wp_parse_args`, `esc_url`, `esc_html`, `esc_attr`, `sanitize_textarea_field`)
* Zero external tracking, telemetry, or forced frontend branding links

Maintained by [UseAITools Studio](https://useaitools.me/tools/) (companion tools: [EU AI Act Article 50 Inspector](https://useaiimage.com/article-50-ai-provenance/), [EU GPSR Label Generator](https://useaitools.me/tools/eu-gpsr-label-generator/), submit AI tools at [useaitools.me/submit/](https://useaitools.me/submit/)).

== Frequently Asked Questions ==

= Does this plugin make background requests to external servers? =

No. `/llms.txt`, virtual `robots.txt` rules, and the `[ai_disclosure]` shortcode run 100% locally inside WordPress with zero telemetry or hidden outbound HTTP calls. Links on the Settings screen to live GEO or Article 50 auditors only open in a new tab when you manually click them.

= Does it insert branding links on my frontend site? =

Never. `[ai_disclosure]` renders clean, escapable HTML only where you place the shortcode, with zero forced external links.

== Installation ==

1. Upload `useaitools-llms-txt-geo-v1.1.0.zip` via `Plugins -> Add New -> Upload Plugin` (or extract into `/wp-content/plugins/useaitools-llms-txt-geo/`).
2. Activate the plugin and visit `Settings -> LLMs.txt & GEO` (rewrite rules flush cleanly on activation).
3. Verify `https://yoursite.com/llms.txt` returns clean `text/plain` Markdown and optionally add `[ai_disclosure]` inside AI-assisted posts.

== Changelog ==

= 1.1.0 =
* Added EU AI Act Article 50 `[ai_disclosure]` shortcode and conditional `ai-disclosure` / `ai-provenance-standard` `<meta>` tag emitter.
* Added explicit virtual `robots.txt` toggle allowing AI search crawlers (`GPTBot`, `OAI-SearchBot`, `ClaudeBot`, `PerplexityBot`).
* Added `uninstall.php` clean option removal, `X-Content-Type-Options: nosniff` header, shortcode stripping in `/llms.txt` excerpts, and admin one-click audit links.

= 1.0.0 =
* Initial release with `/llms.txt` rewrite endpoint, admin settings page, and sanitization.
