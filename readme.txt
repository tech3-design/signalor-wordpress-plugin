=== Signalor GEO ===
Contributors: signalor
Tags: seo, geo, ai, schema, llms, visibility
Requires at least: 5.6
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later

Receive and apply GEO (Generative Engine Optimization) fixes from Signalor.ai.

== Description ==

Signalor GEO is a companion plugin for [Signalor.ai](https://signalor.ai) — the AI-powered brand visibility and GEO analysis platform.

This plugin acts as a secure executor on your WordPress site. When you approve a fix in the Signalor dashboard, this plugin applies it to your site:

* **Content fixes** — adds citations, FAQ sections, structured content
* **Schema markup** — injects JSON-LD structured data into your pages
* **SEO meta** — updates title tags and meta descriptions (Yoast + RankMath compatible)
* **llms.txt** — creates and serves an llms.txt file for AI crawlers

The plugin exposes a simple REST API authenticated via API key. No admin UI needed — everything is controlled from your Signalor dashboard.

== Installation ==

1. Upload the `signalor` folder to `/wp-content/plugins/`
2. Activate the plugin
3. Visit `https://your-site.com/wp-json/signalor/v1/connect` to get your API key
4. Enter the API key in your Signalor dashboard settings

== Changelog ==

= 1.0.0 =
* Initial release
* REST API endpoints for content, schema, meta, and llms.txt fixes
* JSON-LD injection via wp_head
* Virtual llms.txt page with auto-generated content
