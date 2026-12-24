# Lightblock

Lightblock provides lightweight, server-rendered Gutenberg blocks for displaying Google PageSpeed Insights and Lighthouse scores and metrics on WordPress sites.

## Included Blocks

- **Lightblock Gauge** (`lightblock/gauge`) — Displays a score gauge for Performance, Accessibility, Best Practices, or SEO. Supports configurable size (`small`, `medium`, `large`), label visibility, and data source (`site` or `current` post with fallback to site home). Zero front-end JavaScript.
- **Lightblock Exp Gauge** (`lightblock/exp-gauge`) — Displays the Lighthouse Performance score with an interactive breakdown of the weighted metrics (FCP, LCP, TBT, CLS, SI). Supports expanded or collapsed initial state, pointer and keyboard focus highlighting, and `prefers-reduced-motion`.
- **Lightblock Metric** (`lightblock/metric`) — Displays FCP, LCP, TBT, CLS, and SI in a container-query responsive grid with an editable heading, toggleable metric descriptions, and real capture metadata with accessible popover tooltips.

## Configuration

1. Install the plugin in `wp-content/plugins/lightblock` and activate it.
2. Go to **Settings → Lightblock** to configure:
   - **PageSpeed Insights API key** (stored in `lightblock_pagespeed_api_key`, never exposed to the browser)
   - **Default strategy** (`mobile` or `desktop`, stored in `lightblock_pagespeed_strategy`)
   - Manual **Refresh PageSpeed data** trigger and live **Site Home Report** tables.
3. Add any Lightblock block in the editor. Each block renders a live preview of cached data and includes a **PageSpeed Insights** inspector panel to pick the data source and refresh reports.

## APIs & WP-CLI

### REST API (`lightblock/v1`)
- `GET /wp-json/lightblock/v1/data?source=site|current&post_id=<id>` — Returns cached report status and data (requires `edit_posts`). Never returns the API key.
- `POST /wp-json/lightblock/v1/refresh` — Fetches a fresh PageSpeed Insights report (accepts `post_id` and `strategy`; requires `manage_options`, filterable via `lightblock_refresh_capability`).
- `GET /wp-json/lightblock/v1/settings` — Returns settings status and cached home report (requires `manage_options`). Never returns the API key.
- `POST /wp-json/lightblock/v1/settings` — Updates API key (or clears it with `clear_api_key`) and default strategy (requires `manage_options`).

### WordPress Abilities API (WP 6.9+)
- `lightblock/get-pagespeed-data` (readonly)
- `lightblock/refresh-pagespeed-data`

### WP-CLI
```sh
wp lightblock refresh [--post_id=<id>] [--strategy=<mobile|desktop>]
wp lightblock status [--post_id=<id>]
```

### PHP API
```php
Lightblock_Pagespeed_Api::get_cached_data( ?int $post_id = null, bool $fallback_to_home = false );
Lightblock_Pagespeed_Api::refresh( ?int $post_id = null, ?string $strategy = null );
```

## Requirements

- WordPress 6.8 or later (tested up to 7.0)
- PHP 8.0 or later
- Node.js 22.22+ (for building from source)

## Development

```sh
npm install
npm run build
npm run start
npm run typecheck
npm run lint:js
npm run lint:css
npm run format
npm run plugin-zip
```

## License

GPL-2.0-or-later.
