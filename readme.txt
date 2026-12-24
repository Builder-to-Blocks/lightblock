=== Lightblock ===
Contributors:      builder2blocks
Tags:              block, pagespeed, lighthouse, performance, core-web-vitals
Requires at least: 6.8
Tested up to:      7.0
Requires PHP:      8.0
Stable tag:        1.0.0
License:           GPL-2.0-or-later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

Lightweight, server-rendered Gutenberg blocks for Google PageSpeed Insights and Lighthouse scores and metrics.

== Description ==

Lightblock fetches and caches Google PageSpeed Insights reports server-side and displays them through three lightweight, accessible Gutenberg blocks:

* **Lightblock Gauge** — Displays a circular Lighthouse score gauge for Performance, Accessibility, Best Practices, or SEO with zero front-end JavaScript.
* **Lightblock Exp Gauge** — Displays the Performance score with an interactive breakdown of the weighted Lighthouse metrics (FCP, LCP, TBT, CLS, SI) supporting pointer hover and keyboard focus.
* **Lightblock Metric** — Displays First Contentful Paint, Largest Contentful Paint, Total Blocking Time, Cumulative Layout Shift, and Speed Index with toggleable descriptions and capture metadata.

Configure your Google PageSpeed Insights API key and default strategy (Mobile or Desktop) under **Settings → Lightblock**. Refresh reports from the settings screen, the block editor inspector, the `lightblock/v1` REST API, the WordPress 6.9+ Abilities API, or WP-CLI (`wp lightblock refresh`).

Front-end page views read cached data only and never expose the API key or make external requests.

== External Services ==

This plugin connects to the **Google PageSpeed Insights API v5** (`https://www.googleapis.com/pagespeedonline/v5/runPagespeed`) to run Lighthouse audits and retrieve performance scores and Core Web Vitals metrics.

* **What data is sent:** The URL being tested (your site home URL or a selected post permalink), the chosen testing strategy (`mobile` or `desktop`), the requested Lighthouse categories (`performance`, `accessibility`, `best-practices`, `seo`), and your optional Google API key if configured.
* **When it is sent:** Requests are triggered strictly on demand by an authenticated administrator via **Settings → Lightblock**, the block editor refresh button, the authenticated `POST /wp-json/lightblock/v1/refresh` REST endpoint, the `lightblock/refresh-pagespeed-data` ability, or the `wp lightblock refresh` WP-CLI command. No requests are ever sent on plugin activation or during front-end page loads.
* **Service terms and privacy policy:**
  * Google APIs Terms of Service: https://developers.google.com/terms
  * Google Privacy Policy: https://policies.google.com/privacy

== Source Code ==

Compiled JavaScript and CSS assets in `build/` are generated from the human-readable TypeScript and SCSS source files included in `src/`.

To rebuild locally (requires Node.js 22.22 or later):

1. `npm install`
2. `npm run build`

Third-party libraries bundled into the admin settings script (`build/admin/settings.js`):

* `@wordpress/admin-ui` (GPL-2.0-or-later)
* `@wordpress/ui` (GPL-2.0-or-later)
* `@wordpress/icons` (GPL-2.0-or-later)
* `@base-ui/react` (MIT)
* `clsx` (MIT)

== Installation ==

1. Upload the `lightblock` folder to `/wp-content/plugins/lightblock`, or upload `lightblock.zip` via **Plugins → Add New → Upload Plugin**.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Go to **Settings → Lightblock** to add your optional Google PageSpeed Insights API key, choose a default strategy (Mobile or Desktop), and capture your first report.
4. Insert **Lightblock Gauge**, **Lightblock Exp Gauge**, or **Lightblock Metric** in the block editor.

== Frequently Asked Questions ==

= Does this plugin make API requests on every page view? =

No. Front-end visitors only see cached scores and metrics stored in WordPress. API requests occur strictly when an administrator triggers a refresh.

= Is a Google PageSpeed Insights API key required? =

An API key is optional for occasional testing, but strongly recommended to avoid anonymous quota limits. Your API key is stored server-side and is never sent back to the browser.

= Can I display scores for an individual post or page? =

Yes. Every block provides a **Data source** setting in the inspector allowing you to choose between the site home page report or the current post/page report (with automatic fallback to the site home report).

== Screenshots ==

1. Settings → Lightblock admin screen with API key configuration, default strategy, and live Site Home Report tables.
2. Lightblock Gauge blocks showing Performance, Accessibility, Best Practices, and SEO scores.
3. Lightblock Exp Gauge block displaying the weighted Performance metric breakdown.
4. Lightblock Metric block displaying Core Web Vitals with toggleable descriptions and capture metadata.

== Changelog ==

= 1.0.0 =
* Initial public release with Lightblock Gauge, Lightblock Exp Gauge, and Lightblock Metric blocks, modern WordPress Admin UI settings screen, REST API (`lightblock/v1`), WordPress 6.9+ Abilities API, and WP-CLI support.
