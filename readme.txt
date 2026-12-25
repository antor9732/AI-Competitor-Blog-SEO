=== AI Competitor Blog SEO ===
Contributors: mmahmudul47
Tags: ai, seo, competitor analysis, blog generator, content gap
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Competitor tracking, content-gap ideas, SEO scoring, similarity checks and AI blog drafts inside your WordPress admin.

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

In Premium mode the plugin sends your topics, keywords, prompts and site category names to the OpenAI API (https://api.openai.com) using your own API key. Terms of use: https://openai.com/policies/terms-of-use/ . Privacy policy: https://openai.com/policies/privacy-policy/ . Competitor crawling requests the RSS feed or sitemap of the domains you add. Sandbox mode makes no AI requests.

== Changelog ==

= 1.1.1 =
* Fixed: unexpected input could cause a server error; long names, keywords and topics are now limited.
* Fixed: admin screens on small screens; buttons a user cannot use are hidden.
* Fixed: sitemap indexes and unreadable feed dates are handled when crawling.
* Old jobs and cached competitor articles are now cleaned up.
* Requires WordPress 6.2 or newer. Plugin Check fixes.

= 1.1.0 =
* Security: the API key is no longer returned to the browser; the job worker endpoint now requires a secret; publishing and post audits respect user capabilities; redirects are validated when crawling.
* Fixed: background queue cron was never scheduled; jobs could run twice or stay stuck.
* Fixed: failed AI calls no longer create placeholder posts.
* Fixed: settings export and import, SEO audit warnings, dashboard figures, restoring removed competitors.
* Updated: retired OpenAI models replaced (gpt-6-luna, gpt-image-2.6-flare).
* Plugin data is kept on uninstall unless you enable deletion in Settings.

= 1.0.0 =
* Initial production release.

