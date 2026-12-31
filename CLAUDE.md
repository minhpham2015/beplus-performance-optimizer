# CLAUDE.md — Beplus Performance Booster

Guidance for Claude Code (or any AI agent) working in this repository.

## What this is

A WordPress front-end performance plugin: JS/CSS minification, lazy load,
asset cleanup (emoji/embed/block-CSS/WooCommerce-on-non-shop-pages), CDN
rewrite, Redis/Memcached object cache (drop-in), `.htaccess` browser-cache
and compression rules. Published on WordPress.org as
`beplus-performance-optimizer` (note: internal slug/class prefix is
`beplus-performance-booster`/`BEPLUSPB` — the plugin was renamed after the
WordPress.org listing was already live; don't "fix" this mismatch without
checking whether it would break the SVN slug binding).

## Architecture

- `beplus-performance-booster.php` — bootstrap, defines `BEPLUSPB_VERSION`,
  loads `includes/class-bepluspb-*.php`.
- `includes/class-bepluspb-admin.php` — `BEPLUSPB_Admin` core: hook
  registration (`init()`), assets, Settings API registration,
  `sanitize_options()` and `render_settings_page()`. The rest of the class
  lives in PHP **traits** under `includes/admin/` (one file per concern:
  `tabs-basic`, `tabs-delivery`, `tabs-status`, `tabs-misc`,
  `tabs-object-cache`, `browser-cache`, `admin-bar`, `actions` (admin-post handlers, master
  toggle, purge, notices), `meta-box`, `ajax-object-cache`,
  `ajax-cloudflare`). Traits (not separate classes) keep `self::`/visibility
  and `array( __CLASS__, '…' )` hook callbacks unchanged. New admin code goes
  in the matching trait, never back into the main file. Tests that grep admin
  source must use `bepluspb_admin_source()` (`tests/helpers/admin-source.php`),
  and `tests/test-admin-class-split.php` guards the method inventory — update
  `tests/helpers/admin-methods.txt` when you add/remove a method.
- Overview score: `BEPLUSPB_Health` (`evaluate()` is pure; `check()` requests only the home page of this site and up to
  `MAX_FILES` of the plugin's own files in it (or one WordPress file), no redirects, no address from a request, only from the administrator's
  Overview). Never count an optimization the recommended plan leaves off, and never call the site broken because the
  loopback request was refused. Drawn by `includes/admin/trait-bepluspb-admin-health.php`. `admin.js` never uses `innerHTML`.
- Browser cache card (`trait-bepluspb-admin-browser-cache.php`, measured by `BEPLUSPB_Health::check_files()`): the answer
  of the server counts, `SERVER_SOFTWARE` is only a guess. Fixed list of WordPress files, no address from a request; the
  AJAX handler takes header text from the administrator's browser, nothing else. The lines for nginx must never contain a
  `location` or `add_header` (a regex location opens files the site blocks); try changes with a real nginx.
  A field that some servers do not show needs a marker field (`cache_headers_form`), or saving there resets it.
  Test: `tests/test-browser-cache-check.php`.
- Settings page frame: `includes/admin/trait-bepluspb-admin-shell.php` (header, grouped menu, page titles, collapsed
  sections, the informational "Beplus Pro" page). One menu entry = one panel `#bepluspb-tab-{id}`
  (a link, so `.no-js` rules in the stylesheet open and save pages without JavaScript); panels of built-in
  settings share ONE form (`#bepluspb-settings-form`), so every option must have its field in it exactly once
  (`tests/test-admin-pages.php`). Old ids (`cache_files`, `advanced`) stay as aliases in `admin.js`. A switch that saves
  by itself (AJAX) must also update the form through `storeInForm()`, or a later save reverts it. Export/import and "defaults" (2.0.0, `admin.js`) only read and fill in this form, never add an upload endpoint for them. The Export & import page (`render_section_transfer()`, tabs-misc) has no option, so its panel is outside the form;
  an option that holds a secret or belongs to one site must match `ONE_SITE` there (test: `tests/test-settings-transfer.php`). The header search indexes `.bepluspb-form-row` labels and `.bepluspb-card-header h2` in
  the browser: a new setting needs a row with a label, nothing else (a renamed one keeps its old name in `data-keywords`). Text under a
  setting: sentence case, "clear" (never "purge") a cache, the same option name everywhere; one or two short sentences, the details go in `self::more()` ("Learn more"). Styles:
  `assets/css/admin-settings.css` (settings page only, colours as `--bpb-*`); `assets/css/admin.css` is loaded on every
  admin page and holds only the admin bar, the "cache cleared" message and the meta box. Core resets everything in the bar
  (`#wpadminbar *`), so rules there start with `#wpadminbar`. The LCP and Critical CSS tools draw through `assets/js/panel.js`.
- Notices on the settings page: `admin.js` puts those of WordPress and other plugins in one closed line (`.bepluspb-others`). A notice of
  this plugin or an add-on needs the class `bepluspb-notice` to stay visible. Never drop or dismiss a foreign notice.
- Add-on extension points (1.3.9): filter `bepluspb_admin_tabs` and action `bepluspb_admin_tab_panel`.
  Filter `bepluspb_admin_tab_meta` places an added page in the menu (group, icon, badge, intro, or `attach` to a page).
  Filter `bepluspb_show_recommendations` (2.0.0) hides Recommended settings when an add-on chooses the settings itself. The separate
  Pro plugin (repo `beplus-performance-optimizer-pro`) depends on them: don't rename or remove them. It keeps its
  settings in its own option, never inside `bepluspb_settings`.
- `includes/class-bepluspb-htaccess.php` — writes browser-cache/gzip/brotli
  rules into the root `.htaccess` via WordPress core's
  `insert_with_markers()`. Rules are hardcoded/static — never make them
  accept unsanitized user input.
- `includes/class-bepluspb-object-cache.php` — manages the object-cache
  drop-in lifecycle (install/remove `wp-content/object-cache.php`, write/
  read the guarded `wp-content/.bepluspb_oc.php` config, connection test).
  **This is the highest-risk file in the plugin — see Hard Rules below.**
- `includes/class-bepluspb-dropin-workflow.php` — transactional replace/
  backup/restore of a *foreign* `object-cache.php` (identity checks, backups
  in `wp-content/bepluspb-backups/` which must stay web-denied, and `exec()`
  of a verified PHP CLI binary for lint/probe). Arguments must always go
  through `escapeshellarg()`, and it must fail safe when `exec` is disabled.
- `lib/object-cache.php` — the actual drop-in WordPress core loads directly
  into `wp-content/object-cache.php`. Runs extremely early in bootstrap,
  before most WordPress security machinery. Any bug here has an outsized
  blast radius compared to a normal plugin file.
  **Never declare a global `wp_cache_*()` function unconditionally in this file,
  and never `require` core's `cache.php` from it:** PHP hoists top-level
  functions at compile time, so an early `return` does not stop them, and core's
  own `cache.php` then dies with "Cannot redeclare wp_cache_init()" (whole-site
  fatal, see "Known bugs" 2026-11-12). When the config is off the file must define
  nothing and `return`. Changing the file means a new `BEPLUSPB_DROPIN_BUILD_ID`
  in all three places (this file, `BEPLUSPB_Object_Cache`,
  `BEPLUSPB_Dropin_Workflow`), keeping the old ids in `KNOWN_DROPIN_BUILD_IDS`.
  Sites keep the OLD file in `wp-content` until the admin reinstalls it, so any
  plugin-side code must stay safe next to an outdated drop-in
  (`is_outdated_dropin_installed()`).
  **The backend may be older than the database** (drop-in not in use for a while, backend unreachable during a change):
  `wp-content/.bepluspb_oc_stale` says so, and `_flush_if_stale()` flushes this site's keys before anything is read
  (flush, delete the file, flush again). Every write/delete/flush in the drop-in that does not reach the backend must call
  `_mark_stale()`; `add()` and reads must not (they would cost a flush for nothing). Install, foreign replace and a changed
  config write the file. If it cannot be deleted the drop-in works without the backend. Test:
  `tests/test-object-cache-stale-backend.php`.
  **Objects are never sent to the backend** (`_has_object()`, any group, nested too): they cannot survive Hard Rule #2,
  so they stay in the request's memory and one found in the backend is a miss. **Multisite:** both the backend key and
  the in-memory group (`_memory_group()`) carry the blog prefix; keep them in step or `switch_to_blog()` reads and
  writes another site's data. There is one drop-in and one config for the installation, so only a network
  administrator on the main site may change them: every entry point checks `BEPLUSPB_Object_Cache::is_managed_here()`
  (after nonce and `manage_options`). Tests: `tests/test-object-cache-multisite.php`, `-multisite-dropin.php`.
- `includes/class-bepluspb-images.php` / `includes/class-bepluspb-lazy-html.php` — two lazy-load engines chosen by
  `lazy_engine`. `core` (default) never rewrites HTML: it only adjusts the attributes WordPress Core generates.
  `html` (opt-in) rewrites the final page HTML for images (placeholder + `data-bpb-*` + `<noscript>` + one inline
  IntersectionObserver loader). Keep it fail-open: only complete HTML documents, never inside script/style/
  noscript/template/textarea/comments or the `<head>`, native `loading="lazy"` when a CSP blocks inline scripts, and
  leave the first N images, eager/high-priority/no-lazy images and other lazy loaders' markers alone. Iframes only get
  the native `loading="lazy"` (never a JS placeholder), or with `lazy_html_youtube` a `srcdoc` preview for YouTube (no script on the page;
  `allow` must name the player's origin, everything put in `srcdoc` goes through `escape()` twice); images inside sliders are released when the SLIDER is near
  the viewport (clipped slides never intersect on their own).
- `includes/class-bepluspb-js.php` + `assets/js/delay.js` / `delay-advanced.js` — Delay JS. Never delay what must run
  at once: `is_builtin_excluded()` (consent banners, Elementor's `lazyloadRunObserver`, `no-js` togglers, other lazy
  loaders) and the opt-out attributes (`has_opt_out_attr()`: `data-no-optimize`, `data-cfasync="false"`…). `delay.js`
  (Simple) replays `DOMContentLoaded`/`load` listeners for scripts that run after the page loaded (Contact Form 7
  needs it). `delay-advanced.js` is derived from WP Meteor (GPLv3+): keep its attribution if you touch it.
  Browser tests: `docs/delay-js-browser-test.js`.
  Opt-out attributes (`has_opt_out_attr()`) can be overridden per keyword by the administrator (`js_ignore_optout`,
  `ignores_opt_out()`); the built-in list and Exclude JS Files still win, and Advanced Pass 1 must tag the inline script
  (`FORCE_DELAY_ATTR`) because Pass 2 does not see its code.
  The WooCommerce cart and checkout get no Delay JS at all (`BEPLUSPB_Compat::page_needs_scripts_now()`): their blocks
  need dozens of shared React files, so excluding single scripts cannot work.
  Delay JS exclusion rules (both modes, `BEPLUSPB_JS`): a script that runs at once (administrator's Exclude JS box,
  Automatic Exclusions, built-in list) must take everything it needs with it, or it throws "X is not defined":
  Simple mode leaves the recursive dependencies of such a script alone (`dependencies_of_undelayed_scripts()`);
  Advanced mode also leaves its inline `<handle>-js-before|extra|after|translations` blocks and libraries alone
  (`id_is_undelayed()`, matched by the WordPress script tag id). Advanced replays every script in order, so
  Automatic Exclusions rules flagged `replay` (Elementor, XStore) are NOT applied to it: pass the context
  `'delay_advanced'` to `bepluspb_exclude_list()` / `BEPLUSPB_Compat::exclusions()`. Never put the "never delay"
  handles (jquery...) into the Advanced rules, and never add `to_do`/`done` to the dependency cache signature
  (they change per printed script and made it rebuild once per tag).
- `includes/class-bepluspb-delay-rules.php` (`BEPLUSPB_Delay_Rules`) — Delay-ONLY exclusions (never Defer/Minify): the
  "Never delay" list of third-party services and plugins (`js_delay_skip`: static `services()` list with URL and inline
  keywords, plugins matched by folder; the Pro add-on adds to it per page through the option), the
  `js_delay_exclude` box, per page type presets/keywords (`js_delay_rules`, types product/shop/home from
  `page_type()`, resolved at `template_redirect` for Advanced) and the admin-only debug report. Match script HANDLE too
  (Minify renames files to `{handle}-{hash}.js`; Advanced reads it from the tag id). `re:` lines are compiled through
  `compile_regex()` (length/count caps, invalid = dropped on save, never matches at runtime, subjects truncated) — never
  build a regex from request data. The rules plug into `BEPLUSPB_JS::is_undelayed_by_rule()` so dependencies and inline
  data are kept automatically. The debug report is an HTML comment for `manage_options` users only (escape `--`, `<`, `>`).
  The ONLY front-end DB write of this feature is `save_seen()`: an administrator's debug request (`debug_on()`) merges the
  valid handles it saw into the non-autoloaded `bepluspb_delay_seen` option (capped, only when changed, via `update_option`).
  Never call it for visitors and never store request data other than validated handles and cleaned URLs.
- `includes/class-bepluspb-minify.php`, `-css.php`, `-js.php`, `-html.php`,
  `-ucss.php` — asset processing pipeline; `url_to_path()` in minify.php
  resolves enqueued URLs to filesystem paths and is shared by css.php/ucss.php.
  Minify is initialised BEHIND the administrator gate in `bepluspb_boot_frontend()`
  (admins see the original CSS/JS, every other logged-in user is optimised like a
  visitor) — it makes no login decision of its own; don't re-add a per-user option.
  `-ucss.php` (`BEPLUSPB_UCSS`) implements "Remove Unused CSS": a pure-PHP
  static-text match against rendered HTML (not a real browser render), cached
  per page URL + per stylesheet in `wp-content/uploads/bepluspb-cache/`. The token set
  is the UNION over visits (`ucss-tokens-<tag>.txt`; its version is part of the cache
  file name — never serve a rebuilt file under an unchanged name); names of cached assets come from the source's CONTENT, never its mtime (Ocean Extra rewrites identical files on every view: 404s and constant page cache purges); files made with `tempnam()` are 0600, so `chmod` 0644 or the web server answers 403, and a request
  that rebuilds is flagged `BEPLUSPB_UCSS::is_building()` so the page cache skips it. See
  Hard Rule #7 for its cache-invalidation requirements.
- Full-page buffers (Page Cache > UCSS > HTML > CDN > lazy HTML > core's own on classic themes, WP 6.9+ > Delay JS): always work in
  the `ob_start()` callback (`BEPLUSPB_Utils::transform_buffer()`), never by collecting the buffer at `shutdown`: another
  buffer may be on top. No `ob_start()` in a callback (fatal). Test: `tests/test-page-buffers.php`.
- `includes/class-bepluspb-page-cache.php` + `lib/class-bepluspb-page-cache-engine.php`
  — static-HTML page cache for anonymous visitors (v1.2.0, opt-in). The
  **engine** is plain PHP with NO WordPress functions because it runs from the
  `wp-content/advanced-cache.php` stub before WordPress loads (or from the
  plugin file as a fallback when `WP_CACHE` is off / a foreign drop-in owns the
  slot). It owns request matching, serving, atomic storing and confined
  purging. The **class** owns config (`wp-content/.bepluspb_pc.php`, same
  `<?php exit; ?>` guard as Rule #1), stub install/removal, the capture buffer
  (opened at `template_redirect` priority -100 so it is outermost) and all
  invalidation hooks. See Hard Rule #8.
  **Multisite:** nothing is shared between sites except the stub. Each site has its own config
  `wp-content/.bepluspb_pc_sites/<site id>.php` and page root `cache/bepluspb-pages/site-<id>/`; before WordPress
  knows the site, the engine finds it through pointer files `h-<md5(host|path)>.php` (longest site path wins) that
  only count while the target config lists that address. `config_file()`/`cache_root()` follow `switch_to_blog()`, so
  never build these paths by hand. `$blog_id` is already 1 before the site is known: test `$current_blog` too.
  Never write a config for a site while another one is loaded (its plugins decide cookies/exclusions): call
  `shutdown()` and let its next visit repair it. Whatever all sites share (plugins, themes, users) calls
  `purge_network()`. Single-site paths and format are unchanged. Test: `tests/test-page-cache-multisite.php`.
- `includes/class-bepluspb-cli.php` — WP-CLI commands (`wp bepluspb status|purge|preload`), required from the main
  file only inside `if ( defined( 'WP_CLI' ) && WP_CLI )`. Thin wrappers over existing methods: no request data, no
  new file/DB/network surface, Object Cache never purged, Cloudflare only with `--cloudflare`. Keep it that way; a new
  command needs its own assertions in `tests/test-cli.php`.
- `includes/class-bepluspb-page-cache-preload.php` — optional cache warm-up
  (v1.2.0, `page_cache_preload`, default off). WP-Cron only; URL list is built from
  the site's own published content and every request is re-checked with
  `is_own_url()` (same host/port, http(s), no query, no credentials, redirects off,
  no cookies). Never add a user-supplied URL/sitemap source or follow redirects —
  that would turn it into an SSRF vector. Treat the `bepluspb_page_cache_preload_urls`
  filter output as untrusted (it is re-validated).
- `includes/class-bepluspb-cdn.php` — rewrites enqueued/media/content URLs
  to a configured CDN domain. Does NOT make outbound HTTP requests itself
  (string rewrite only) — keep it that way, don't add a "verify CDN URL is
  reachable" feature that turns this into an SSRF vector. Also implements
  optional WebP/AVIF substitution (`$opts['cdn_webp_avif']`, added v1.0.9,
  default off): for `.jpg`/`.jpeg`/`.png` paths, if the visitor's `Accept`
  header declares AVIF/WebP support AND a same-named sibling file already
  exists on disk (checked via `sibling_file_exists()`, which realpath()s
  and prefix-checks against `ABSPATH` per Hard Rule #3), the sibling path
  is swapped in (AVIF preferred over WebP when both exist/are accepted).
  Because the HTML then varies by `Accept`, `buffer_start()` sends
  `Vary: Accept` (non-replacing) whenever this option is on — keep it, or
  page caches/Cloudflare will serve AVIF/WebP URLs to browsers that can't
  decode them.
  Roadmap #12 (automatic WebP/AVIF conversion) would change that promise: if it is ever built, update this paragraph
  first, keep it opt-in and path-validated (Hard Rule #3), and run it as a bounded background job, never during a
  visitor's request.
  This class still never creates/converts images itself — only swaps the
  URL when the file is already present (produced by WP core 6.5+, a theme
  build step, or another plugin/service).
- Settings API trap (`BEPLUSPB_Admin::sanitize_options()` is the `sanitize_callback`): it runs on EVERY
  `update_option( BEPLUSPB_OPTIONS_KEY )`, including the ones made by AJAX handlers, and rebuilds the row from its
  input. Anything it deliberately keeps from the stored row (the Cloudflare zone) is overwritten by the stale stored
  value unless the handler passes it through (`$cf_zone_override`, set only by Test Connection for its own save).
- `includes/class-bepluspb-cloudflare.php` — Cloudflare API integration,
  never runs on a regular front-end page load: zone lookup by API Token
  (`test_connection_and_fetch_zone()`), cache
  purge (`purge_all()`, wired into the existing `handle_clear_cache()` in
  `class-bepluspb-admin.php` when `cloudflare_enabled` is on — no separate
  purge button needed for the common case), Development Mode on/off/
  status, and the opt-in "Purge Edited Pages" (`cloudflare_purge_on_edit`, v1.4.0
  work): on a post save (wp-admin, REST, WP-Cron, WP-CLI only — `is_save_context()`)
  the URLs of that post are queued and purged by URL at `shutdown`. The URL list
  is derived from the post, never from request data, and `clean_urls()` keeps only
  this site's own scheme/host/port; more than `MAX_FILES` purges the zone once
  with a cooldown. Keep it that way: no URL from a form or a query string. **API Token auth only** (`Authorization: Bearer`), no legacy
  Global API Key support. Token/zone are stored as plain `wp_options`
  fields (`cloudflare_api_token`, `cloudflare_zone_id`, `cloudflare_zone_name`)
  — deliberately NOT a separate file like `.bepluspb_oc.php`, since a DB
  option is not servable over HTTP the way a static file is. `zone_id`/
  `zone_name` are never accepted from the settings form directly (see
  `sanitize_options()`) — they are only ever written by the "Test
  Connection" AJAX handler (`handle_ajax_cf_test_connection()`), so a
  stale/mismatched zone can never be hand-typed. Never logs the token or
  raw request/response (same sensitivity class as the Object Cache Redis
  password — see Hard Rule #1 — just DB-stored instead of file-stored).
- `includes/class-bepluspb-priority-images.php` — "Priority Images" (LCP): per-page
  `<link rel="preload" as="image" fetchpriority="high">` (+ `imagesrcset`/`imagesizes` hints saved by the
  analyzer) and `fetchpriority`/no-lazy on matching core-rendered `<img>`. Output only: it never fetches the
  URL. Lines are validated like user input everywhere they enter (`parse()`/`apply_entries()`).
- `includes/class-bepluspb-critical-css.php` + `assets/js/critical-css-generator.js` — Critical CSS per **page
  type** (not URL), RTL sets separate, in its own non-autoloaded option. Stored data is cleaned on save and
  ignored on read if it contains `<`; printed only when something was actually deferred and no CSP forbids
  inline `<style>`. It is independent of the Non-Render-Blocking switch (a page with an entry defers all CSS itself). The generator and `assets/js/lcp-analyzer.js` run in the administrator's browser and save
  through nonce → capability checked AJAX; they never run for visitors.
  Stored CSS is pure ASCII (`database_safe()`: every non-ASCII character becomes a CSS escape) because the option is
  serialized and a database that alters a character changes the `s:N:` byte length, so `unserialize()` fails and
  `get_option()` returns false; `save()` reads the option back and reports a refused/altered write instead of "Saved".
  Size limit `MAX_BYTES` is 250 KB (Elementor pages reach 150-200 KB).
  **An entry belongs to one theme** (`theme` = `theme_id()`, parent|child, URL-encoded): `css_for_request()` is the only
  place that decides whether one may be used, and it skips `theme_state()` `other`. A page with a wrong entry must defer
  nothing, or it flashes. Never delete entries for this reason. Entries without a theme (before 2.0.0, or filtered in by the
  Pro add-on) are refused only on proof (`url()` into another theme's folder and none into the active one).
  A `<link>` whose `media` is only a screen size is deferred as `print` + onload (`SCREEN_SIZE_MEDIA`), only with an entry; the generator keeps that `media` as `@media`.
  The generator must keep the rules that HIDE things (`movedAway()`), the page is analysed logged in but served logged out.
- `includes/class-bepluspb-google-fonts.php` — head buffer (priority 0 … 10000) that adds `font-display` +
  preconnect to Google Fonts URLs, and in "selfhost" mode swaps downloaded stylesheets for local copies.
- `includes/class-bepluspb-google-fonts-local.php` — **the only code that downloads content from a third-party
  server for the site to store and serve** (see Hard Rule #9; the other outbound code is the admin-triggered
  Cloudflare API client and the page-cache preload, which only requests the site's own pages). Everything it
  stores or links comes from a strict parse of Google's stylesheet.
- `includes/class-bepluspb-cleanup.php` — despite the name, this only
  dequeues default WP scripts/styles (emoji, embed, block CSS, WooCommerce
  on non-shop pages). It does NOT touch the database. If you add real DB
  cleanup (revisions/transients/spam comments), it needs its own security
  review — see Hard Rules #4.

## Hard rules — do not violate

1. **The object-cache config must never be web-readable plaintext.**
   It can contain a plaintext Redis/Memcached AUTH password. It now lives in
   `wp-content/.bepluspb_oc.php`: a PHP file whose first line is
   `<?php exit; ?>` (`CONFIG_GUARD`) followed by JSON, written atomically
   (temp file, `chmod 0600`, rename) and verified by `read_config_file()`;
   the drop-in reads it with the same guard. The legacy
   `.bepluspb_oc.json` is only migrated/removed, never read at runtime. The
   original leak (fixed v1.0.5) let `curl` on the `.json` file return the
   full config including the password. CI (`security-regression-guard`)
   enforces the guard, mode and verified write — never weaken them or
   reintroduce a web-addressable config format.

2. **`lib/object-cache.php`'s `unserialize($raw, ...)` must always pass
   `['allowed_classes' => false]`.** The drop-in runs before most of
   WordPress's security layer; combined with rule #1 leaking Redis
   credentials, unrestricted `unserialize()` on cache-backend data is a
   PHP Object Injection → potential RCE chain (fixed v1.0.5). CI enforces
   this too. If a future feature genuinely needs to cache a PHP object,
   solve it with `wp_json_encode()`/`json_decode()` instead of loosening
   this restriction.

3. **Any path built from a URL (enqueued script/style src, uploaded file,
   etc.) that gets turned into a filesystem path MUST be validated with
   `realpath()` + a prefix check against `WP_CONTENT_DIR`/`ABSPATH` before
   `file_exists()`/`file_get_contents()`.** `url_to_path()` in
   `class-bepluspb-minify.php` now does this (fixed v1.0.7): it gates on a
   `.css`/`.js` extension allowlist first, then canonicalizes via the private
   `validate_local_path()` helper. Keep BOTH guards — the extension allowlist
   is what stops a URL resolving to `wp-config.php` (which lives inside
   ABSPATH and passes a realpath-only check). Don't copy the old
   normalize-only pattern into new code; route any new URL→path resolution
   through `validate_local_path()`.

4. **`.htaccess` writes go through `insert_with_markers()` only** — never
   hand-roll regex-based file editing for `.htaccess`. Always check
   `wp_is_writable()` first. `add_rules()` takes a one-time backup
   (`.htaccess.bepluspb-bak`) before its first write (added v1.0.7); keep
   that call, and don't overwrite an existing backup (it holds the pristine
   pre-plugin original).

5. **Every AJAX handler needs nonce check BEFORE capability check**, and
   `current_user_can('manage_options')` (this plugin is admin-only, no
   lower-privilege AJAX surface exists — keep it that way). This has been
   consistent across every handler reviewed; don't be the exception.

6. **No raw `$wpdb->query()`/`get_results()` without `$wpdb->prepare()`.**
   Currently there is exactly one `$wpdb->delete()` call in the entire
   codebase (`uninstall.php`), using the safe array-condition form. Keep
   database access surface minimal — this plugin's job is front-end asset
   optimization, not data management.

7. **Any per-page/per-content cache (Remove Unused CSS, and any future
   similar feature) must invalidate on content-changing events, not just on
   the cached asset's own `filemtime()`.** `BEPLUSPB_UCSS`'s freshness check
   only ever compared the cache file's mtime against the *source stylesheet*
   mtime — it had no way to notice that *page content* changed (fixed
   v1.0.6, see `CHANGELOG.md`). If you add another per-URL content-derived
   cache, register its invalidation hooks (`save_post`,
   `transition_post_status`, `switch_theme`, `customize_save_after` at
   minimum) from `plugins_loaded` — NOT from inside a class's `init()` that
   only runs on the front-end (`is_admin() === false` gate in
   `bepluspb_boot_frontend()`), or wp-admin edits will never trigger the
   purge. See `BEPLUSPB_UCSS::register_invalidation_hooks()` for the
   reference pattern.

8. **Page Cache safety invariants — never weaken:**
   - **Fail open.** The `advanced-cache.php` stub and the engine must never be
     able to take the site down: stub checks the engine file exists, wraps the
     call in `try/catch (\Throwable)`, and any bad/missing config means "render
     normally". Never overwrite or delete a foreign `advanced-cache.php`
     (`is_our_dropin()` marker check). Never edit `wp-config.php` for `WP_CACHE`.
   - **Only anonymous, public, 200 HTML GET pages** are stored. A new cookie,
     header or feature that personalises output must be added to the bypass
     lists (`BYPASS_COOKIES`, `BYPASS_PATHS`) — caching a personalised page and
     serving it to someone else is a data leak.
   - **Never trust request data for filesystem paths.** `Host` must be in the
     config allowlist; the URL path goes through `path_segments()` (strict
     charset, no dot-segments, no encoded `.`/`/`/`\`/NUL, no upper-case) and
     the result is re-checked against the cache root. Deletes stay inside the
     root and never follow symlinks. Keep the extension-less, hash-free layout
     only because of these checks.
   - **Anything that changes rendered HTML must purge it** (Rule #7). That
     includes every settings save (`update_option_bepluspb_settings` → `sync()`)
     and every deletion of an asset file stored pages link to
     (`bepluspb_assets_cache_cleared`). New content-changing hooks go in
     `BEPLUSPB_Page_Cache::register_invalidation_hooks()`, which must run from
     `plugins_loaded`, not the front-end boot.
   - **A HIT must equal what a MISS would have sent.** On a HIT no theme or
     plugin code runs, so anything that changes the response per visitor must be
     part of the cache key or replayed: scheme, device (`mobile` mode,
     `Vary: User-Agent`), `Accept` image format, `vary_cookies` values (hashed
     into the file name, strict charset) and PHP-set security headers
     (`REPLAY_HEADERS` allowlist, `.hdr` sidecar, re-sanitised at serve time —
     never extend it with Set-Cookie/Location/Cache-Control).
   - **Device handling ("auto") is observation-based:** `wp_is_mobile` /
     `pre_get_posts` / `pre_get_comments` observers (registered from
     `plugins_loaded`, strictly read-only — never alter a query or return value)
     decide per page whether it needs `index-d`/`index-m` copies and an
     `index*.lst` "lists other content" marker. Keep `Vary: User-Agent` limited
     to device-aware pages in this mode.
   - **CSP nonces must never be shared between visitors:** the engine records
     them in the `.hdr` sidecar and rotates them on every HIT (body and header);
     such pages get no `Last-Modified`/304. Don't add anything that caches a
     nonce-bearing page without this rotation.
   - **Anything a visitor controls must be bounded.** Variant cookie values must
     match `VARY_VALUE_REGEX` (use the `D` modifier — `$` accepts a trailing
     newline) and a URL directory never holds more than `MAX_VARIANTS` files.
     Don't count sidecars, and don't use `glob()` on cache paths for new code
     (the install path may contain glob metacharacters).
   - **Content that is not a page still changes pages.** Non-public post types
     (templates, template parts, global styles, navigation, blocks, builder
     libraries, forms) purge everything when an editor saves them; only the
     `IGNORED_POST_TYPES` noise (logs, queues, orders) is exempt. Title, slug,
     parent and menu order changes of a published post purge everything because
     menus and child URLs show them elsewhere.
   - **The config's host list must track the site address** (`hosts_in_sync()`,
     checked on every front-end request without touching the database unless it
     is out of sync). A stale list silently disables the cache.
   - **Observation is verified, not assumed:** `observers_ok()` runs the real
     hooks on the live WordPress; when it fails, "auto" must degrade to "separate"
     and an edit must purge everything. A page whose `wp_is_mobile()` answer
     differs from the cache's own classification is not stored.
   - **Never `glob()` cache paths** (use `list_dir()` / directory iterators), and
     keep percent-encoded unreserved characters decoded in `path_segments()` so
     one address is one copy.
    - **Size limit (`page_cache_max_mb`):** enforced by `gc()` only from a complete walk, oldest page first, via
     `remove_page()` (so sidecars go with it). Never evict from a truncated walk, and never count `.hdr`/`.lst`.
   - Anything printed on every page and stored in an option needs to be in
     `SITEWIDE_OPTIONS`/`WOOCOMMERCE_OPTIONS` (or the user's "Extra Settings"
     list); never make transients or frequently-written bookkeeping options purge.
   - What an edit purges depends on whether pages show *other* posts
     (`purges_everything_on_post_change()`); never narrow a purge to "related
     pages" without that check.
   - The capture buffer must stay the OUTERMOST buffer so it stores the final
     HTML, and only stores when the callback sees `START|FINAL` without `CLEAN`.

9. **Third-party downloads — `BEPLUSPB_Google_Fonts_Local` is the only code that fetches content from another
   server for the site to store and serve; keep it narrow.** (The Cloudflare class makes admin-triggered API calls
   with a token, the page-cache preload requests only the site's own pages — each has its own rules above.)
   Exactly two hosts compared for equality (`fonts.googleapis.com`, `fonts.gstatic.com`), HTTPS, `redirection => 0`,
   `reject_unsafe_urls`, no cookies, size/count limits, one `wp_remote_get()` call site, never during a visitor's
   request (front end only queues; WP-Cron or the admin's button downloads). No URL may come from the browser or a
   setting: queue entries are re-validated on every read. The stylesheet is parsed with a strict allowlist and the
   local one is rebuilt from it, never copied; font files need the woff2 signature; files are hash-named and
   written atomically (stylesheet last). Never widen the host check to a suffix/regex match, never follow
   redirects, never add a "custom font URL" feature. `tests/test-google-fonts-local.php` pins all of this (it
   also greps the source for the host list); run `docs/google-fonts-live-test.php` after touching the parser,
   Google changes its stylesheets (the font URLs have no extension, icon fonts add a helper rule).

## Testing before every PR

No PHPUnit suite yet. Minimum bar:

```bash
# 1. Syntax check every touched file
php -l includes/class-bepluspb-whatever.php

# 2. Docker WordPress + MySQL, mount the plugin, activate, click through
#    every settings page checking for Fatal error / Warning / Notice.
# 3. If you touched Object Cache: after saving settings, curl the config
#    file directly — it MUST return 403, not 200:
curl -s http://your-test-site/wp-content/.bepluspb_oc.php   # body must be empty or 403/404 — never JSON/password
curl -s -o /dev/null -w "%{http_code}\n" http://your-test-site/wp-content/.bepluspb_oc.json   # legacy file: must not be 200
# 4. If you touched Minify/CDN: load a real front-end page, confirm no
#    Fatal error, confirm assets still render (view-source, check enqueued
#    script/style URLs actually resolve).
# 5. If you touched .htaccess writing: check the file after save/remove —
#    confirm the marker block appears/disappears cleanly and doesn't
#    corrupt other directives already in the file.
```

## Release procedure

See `docs/RELEASE.md`. Note this repo's default branch is `master`, not
`main` (differs from the sibling `beplus-metadata-ai-analyzer` repo — check
before pushing).

**Dev-only files never ship to WordPress.org:** `.github/`, `CLAUDE.md`,
`CHANGELOG.md`, `docs/`, `tests/`, `composer.json`/`composer.lock`, `phpcs.xml.dist`,
`phpstan.neon.dist`, `phpstan-baseline.neon`, `.gitignore` are repo infrastructure only. The `rsync` command in
`docs/RELEASE.md` explicitly excludes all of them — if you add a new
dev-only file/folder at the repo root, add it to that exclude list too, or
it will accidentally get published to every WordPress site running this
plugin.

## Known bugs (found via live testing, 2026-09-15) — ✅ FIXED same day

✅ **[FIXED, commit after `100e467`]** Object Cache drop-in never
actually connected to Redis/Memcached — silently fell back to
in-memory cache, even when Test Connection and Install both reported
success. Verified live on a real WordPress install (not a simulation):
after `write_config()` → `install_dropin()` in the correct order,
`wp_using_ext_object_cache()` returned `true` and
`get_class($wp_object_cache)` correctly showed the plugin's class —
but reflection on the private `$connected` property showed `false`,
and `$client` was `null`. Root cause: `lib/object-cache.php` declared
`$_bepluspb_oc_cfg = array(...)` (parsed from `.bepluspb_oc.json`) at
file top-level, but WordPress core's `wp_start_object_cache()`
(`wp-includes/load.php`) loads this file via
`require_once WP_CONTENT_DIR . '/object-cache.php'` **from inside a
function**. That made `$_bepluspb_oc_cfg` a local variable of
`wp_start_object_cache()`, not a true PHP global — so when
`wp_cache_init()` later did `global $_bepluspb_oc_cfg;` and
instantiated `new WP_Object_Cache($_bepluspb_oc_cfg)`, it received
`null` instead of the parsed config. The constructor's `_connect()`
then ran with a `null` config coerced to defaults (no password, wrong
host assumptions), the connection silently failed, and the catch-all
`catch (Exception $e)` swallowed it — by design (fail-safe so the site
never breaks), but that same fail-safe hid this bug from admins.
**Fix applied:** added an explicit `global $_bepluspb_oc_cfg;`
declaration immediately before the variable assignment at the top of
`lib/object-cache.php`, forcing it into real global scope regardless
of the calling function's scope. Re-verified live via HTTP (not
WP-CLI, which runs as a separate process and could mask this class of
bug): after the fix, reflection on `$wp_object_cache` shows
`connected: true`, `client: Redis`, `ping(): true`, and Redis actually
receives real WordPress cache keys (`bepluspb:posts:*`,
`bepluspb:post-queries:*`, etc. — 39 keys after a couple of page
loads on a fresh `FLUSHALL`).

✅ **[FIXED, same commit]** Calling `install_dropin()` before the
*first* `write_config()` call used to crash the entire site (WSOD,
HTTP 500), not just Object Cache. If `wp-content/.bepluspb_oc.json`
didn't exist yet or still had `"enabled": false`, the drop-in's own
top-of-file guard (`if (empty($_bepluspb_oc_cfg['enabled'])) {
require_once ABSPATH . WPINC . '/cache.php'; return; }`) loaded
WordPress core's *own* `wp_cache_init()`/`wp_cache_get()`/etc.
**inside the drop-in file**. Core's `wp_start_object_cache()` then
also required `wp-includes/cache.php` in the normal path, or the
drop-in's later unconditional function definitions collided with what
it just required — either way the result was `Cannot redeclare
function wp_cache_init()`, a hard PHP Fatal Error with no
admin-facing message, on every single page load including
`wp-admin`. Only recovery was deleting `wp-content/object-cache.php`
by hand (SSH/SFTP) — no in-dashboard undo once the site was down. The
AJAX handler (`handle_ajax_install_oc()`) always calls
`write_config()` right before `install_dropin()`, which is why this
never surfaced through the normal UI click-path — but any
programmatic/automated call to `install_dropin()` alone (migration
script, WP-CLI, another plugin/API integration) hit this immediately.
**Fix applied:** `install_dropin()` in
`includes/class-bepluspb-object-cache.php` now refuses to proceed
(returns a clear `success: false` error message instead of copying
the file) unless `wp-content/.bepluspb_oc.json` exists AND parses to
an array with `enabled` truthy. Re-verified live: calling
`install_dropin()` on a clean site with no config on disk now returns
`{"success":false,"message":"No Object Cache configuration found
yet..."}`, creates no file, and the site stays at HTTP 200 throughout.

Both originally reproduced, and both fixes re-verified, on
`demo-wordpress.minhopsai.com` (PHP 8.4-FPM + php8.4-redis, Redis 7.x
local with AUTH password) — Redis itself was healthy and reachable
(`redis-cli PING` and a raw `new Redis();
->pconnect()->auth()->ping()` all succeeded) throughout; the original
failures were purely in how the drop-in received/used its own config,
not an infra issue.

## Known bugs (found via live testing, 2026-09-16) — ✅ FIXED same day

✅ **[FIXED]** Default `global_groups` included `'users'`, which crashed
every logged-in page load (WSOD on `wp-admin`, cookie auth silently
broken on the front end) as soon as more than one PHP-FPM
request/process touched a logged-in user. WordPress core calls
`wp_cache_add( $user->ID, $user, 'users' )` (see
`wp-includes/user.php`) — it caches the **actual `WP_User` object**,
not a scalar/array, in this group. Because `'users'` was listed under
`global_groups` (meaning: persist to Redis), the object got
`serialize()`d, sent to Redis, then on the next read
`unserialize($raw, ['allowed_classes' => false])` (Hard Rule #2 — the
RCE-prevention rule, correct and must stay) turned it back into an
**incomplete `stdClass` stub**, not a real `WP_User`. The next line
that touched a `WP_User`-only property/method
(`WP_User::init()` in `wp-includes/class-wp-user.php`) then threw
`Error: The script tried to modify a property on an incomplete
object`, an uncaught fatal — every time a *different* PHP-FPM worker
process handled the next logged-in request (same worker's in-request
`$this->cache` array masked it, which is why this didn't show up in
the single-request testing that verified the 2026-09-15 fixes).
Reproduced live: generated a real WP auth cookie
(`wp_generate_auth_cookie()`), hit `/wp-admin/` and plain page loads
across several separate `curl` requests with Redis flushed first —
`wp-content/debug.log` showed the exact fatal above. **Fix applied:**
moved `'users'` from `global_groups` to `non_persistent_groups` in
both defaults (`lib/object-cache.php`'s `$_bepluspb_oc_cfg` and
`beplus-performance-booster.php`'s `bepluspb_default_options()`). This
keeps `WP_User` objects in the plugin's per-request in-memory array
(same behavior as WP core's own default object cache for a
single-server setup) instead of round-tripping them through Redis's
`unserialize(allowed_classes: false)` — Hard Rule #2 stays untouched
and enforced, this just stops feeding it a real object it can't safely
round-trip. `userslugs` (a sibling group) was checked too and is
already safe — WP core only caches an integer ID there
(`wp_cache_add( $user->user_nicename, $user->ID, 'userslugs' )`), never
an object. Re-verified: 5 consecutive fresh page loads + `/wp-admin/`
+ `/wp-login.php` all returned expected codes with an empty
`debug.log`, and `redis-cli KEYS '*users*'` after the run shows no
`bepluspb:users:*` key (only the untouched `userslugs`/other groups),
confirming `users` no longer round-trips through Redis.

**Anyone who installed Object Cache before this fix should flush Redis
once after upgrading** (`redis-cli FLUSHALL` or use the plugin's
"Clear Cache" action) to purge any already-corrupted cached
`WP_User` entries — otherwise the next read of a stale key can still
throw once before the new config takes over the key's group
classification for future writes.

**Follow-up same day:** the `'users'` fix above wasn't the whole
picture. `wp-admin` still hard-crashed on `options-general.php` (any
admin page rendering the admin bar's update-count bubble) with the
exact same `Error: The script tried to modify a property on an
incomplete object`, this time in
`wp-admin/includes/update.php`/`wp-includes/update.php`. Root cause is
identical in kind: `get_site_transient('update_core'|'update_plugins'|
'update_themes')` returns a real object (`new stdClass()` /
`(object) array(...)` — see `wp-admin/includes/update.php` line ~256
and `wp-includes/update.php` line 24) whenever WP core has one cached,
and `'site-transient'` was still listed in `global_groups` (persisted
to Redis, same `unserialize(allowed_classes: false)` problem as
`'users'`). **Fix applied:** moved `'site-transient'` to
`non_persistent_groups` too, alongside `'users'`. Also caught and
fixed a latent naming bug while auditing every remaining
`global_groups` entry against WP core's actual cache-group names
(`wp-includes/load.php`'s `wp_cache_add_global_groups()` call is the
authoritative list): the defaults said `'usermeta'` but WordPress core
uses `'user_meta'` (with an underscore) — the typo meant this group
was never actually being classified as anything by the drop-in in the
first place (harmless, since `get_metadata()`'s own cache path doesn't
hit `wp_cache_get()` under that literal group name either, but still
corrected for clarity and to not mislead a future reader of this
config into thinking usermeta caching was covered). `userlogins`,
`useremail`, and `site-options` were re-checked and confirmed safe —
WP core only stores scalars (a user ID, or a plain option value) under
those group names, never an object.

Re-verified with the same live-cookie method: `wp-admin/`,
`options-general.php`, `plugins.php`, and `update-core.php` (the page
that reads `update_core` directly) all returned HTTP 200 across 5
separate `curl` requests with Redis flushed first, `debug.log` stayed
empty, and `redis-cli KEYS '*'` afterward shows zero
`bepluspb:users:*` or `bepluspb:site-transient:*` keys while 47 other
cache keys (posts, options, term-queries, etc.) are present and
working normally — persistent caching for the safe groups is intact,
only the two object-bearing groups were pulled out.

**General lesson for future work on this file:** don't assume a
WordPress core cache group is scalar/array-only without grepping core
for every `wp_cache_get()`/`wp_cache_set()`/`wp_cache_add()` call
against that literal group name first. `site-transient` "sounds like"
it should hold simple transient values and doesn't obviously scream
"object" the way `users` does — check, don't guess.

## Known bugs (found 2026-11-12) — ✅ FIXED

✅ **[FIXED]** The 2026-09-15 "install before config" fix above only blocked the
Install button; the drop-in file itself still carried the bug. With its config
disabled/missing/unreadable it did `require_once ABSPATH . WPINC . '/cache.php'; return;`
while its own `wp_cache_*()` functions sat at the top level of the file. PHP declares those
at compile time, before the `return` runs, so core's `cache.php` hit "Cannot redeclare
wp_cache_init()" on every request, wp-admin included. Triggers: unticking "Enable Object
Cache" and saving (the drop-in stays installed), moving a site without the hidden
`.bepluspb_oc.php`, a failed uninstall (config deleted, drop-in left). Reported from a live
site where deleting `object-cache.php` brought it back. **Fix:** disabled config → `return`
without defining anything (core loads its own cache and `wp_using_ext_object_cache()` stays
false); the API is declared inside `if ( ! function_exists( 'wp_cache_init' ) )`; new build id;
saving a disabled config removes an outdated drop-in first; uninstall keeps the config while
a drop-in remains; the Object Cache tab asks for a reinstall when the build is outdated.
Regression test: `tests/test-object-cache-dropin-disabled-load.php` (runs the real file the
way `wp_start_object_cache()` does).

## Known future improvements (not scheduled)

_(none currently — WebP/AVIF auto-serve, previously listed here, shipped in v1.0.9; see `class-bepluspb-cdn.php` above.)_

## Things NOT to do

- Don't let the "Cleanup" module grow into real database cleanup (revision/
  transient/comment deletion) without a dedicated security review — that's
  the highest-risk category of change for this plugin (SQL surface,
  irreversible data loss) and the current 6.5/10 security posture assumes
  zero DB write access outside `uninstall.php`.
- Don't add a "test connection" style AJAX endpoint that lets an admin
  target arbitrary hosts/ports without at least logging what was tested —
  `test_oc` already does this for Redis/Memcached testing (accepted risk,
  admin-only) but don't add more of these casually.
- Don't put Pro/paid code in this plugin. WordPress.org forbids locked or license-gated features in a free
  plugin; Pro (Automation, MCP, Clean Database, image conversion, multisite…) is a separate plugin that extends this one
  through hooks (see `docs/ROADMAP.md`, "Pro roadmap"). This plugin may only advertise Pro with a dismissible,
  informational notice, and a released free feature is never moved behind Pro.
- Don't remove the `.min.js`/`.min.css` skip check in the minifier — it
  exists to avoid double-processing already-minified vendor files.
