=== AI Competitor Blog SEO ===
Contributors: acbsteam
Tags: ai, seo, competitor analysis, blog generator, content gap
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 8.1
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

AI Competitor Blog SEO is a production-grade plugin providing competitor discovery, content-gap analysis, SEO scoring, similarity auditing, and AI blog generation.

== Description ==

AI Competitor Blog SEO (ACBS) delivers advanced competitor intelligence and AI-assisted content generation for WordPress.

Features:
* Competitor Management (Tiered Top/Medium/Lower limits)
* AI-Assisted Competitor Discovery & Sitemap/RSS analysis
* AI Content-Gap & Keyword Analysis
* Sandbox AI Mode ($0 cost, local testing without API key)
* OpenAI Premium Provider Integration
* ACBS SEO Score (1-100) and Content Similarity Audit (Jaccard N-Gram)
* Background Job Processing Manager
* Featured Image Generation & Media Integration
* Settings Backup/Restore (JSON)

== Installation ==

1. Upload `ai-competitor-blog-seo` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Navigate to 'AI Competitor SEO' in the WP Admin sidebar.

== Frequently Asked Questions ==

= Does Sandbox AI require an API key? =
No! Sandbox AI operates locally for testing, development, and basic generation without any external API keys or costs.

== External services ==

In Premium mode the plugin sends your topics, keywords, prompts and site category names to the OpenAI API (https://api.openai.com) using your own API key. Terms: https://openai.com/policies/ . Competitor crawling requests the RSS feed or sitemap of the domains you add. Sandbox mode makes no AI requests.

== Changelog ==

= 1.1.0 =
* Security: the API key is no longer returned to the browser; the job worker endpoint now requires a secret; publishing and post audits respect user capabilities; redirects are validated when crawling.
* Fixed: background queue cron was never scheduled; jobs could run twice or stay stuck.
* Fixed: failed AI calls no longer create placeholder posts.
* Fixed: settings export and import, SEO audit warnings, dashboard figures, restoring removed competitors.
* Updated: retired OpenAI models replaced (gpt-6-luna, gpt-image-2.6-flare).
* Plugin data is kept on uninstall unless you enable deletion in Settings.

= 1.0.0 =
* Initial production release.

