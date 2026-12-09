# Roadmap 1.1.14 → 1.4.0

Progress-tracking file. When asked "how far along are we?", read this file and update the **Status** column.

Status: `TODO` · `DOING` · `REVIEW` (code + automated tests done, waiting for a smoke test on real WordPress) · `DONE` · `BLOCKED`

Last updated: 2026-12-09 · Current version: 1.3.7 (single release of all the 2026-12-09 fixes) on branch `claude/sleepy-curie-wkjhm6` (not yet merged into `master`, which is at 1.3.6) · Default branch: `master`

> **About milestone names:** items #6–#10 and #13 were originally planned for 1.3.0/1.4.0 but actually shipped together in **1.3.5**. The 1.3.0/1.4.0 names are now just feature groups, not version numbers. The real 1.4.0 milestone will contain #11, #12, #14, #15.
>
> **Not yet smoke-tested on real WordPress:** #6–#10 and #13 (status `REVIEW`, test suites H1–H6, S1–S6, A1–A5, C1–C4, T1–T3 below). They stay out of `DONE` until those runs are finished. Repo check 2026-11-30: 70/70 `tests/test-*.php` files passed; 2026-12-09: the repo now has 72 test files (not re-run), GitHub CI status still not confirmed.
>
> **Smoke tests on real WordPress finished (2026-11-19):** Page Cache #1–#30, Delay JS #31–#32, Object Cache O1–O5 and the 1.3.x features (Critical CSS Generator, Self-host Google Fonts, HTML lazy load, Priority Images) all passed. Next: confirm CI is green on `master`, then #7–#10.

## 1.2.0 — Page cache (the biggest gap) — code already in 1.1.14, #4 remains to close the 1.2.0 milestone

| # | Feature | Notes | Status |
|---|---|---|---|
| 1 | Static HTML page cache (`advanced-cache.php`, writes to `wp-content/cache/`) | Thin stub + `lib/class-bepluspb-page-cache-engine.php`; falls back to serving from the plugin when `WP_CACHE` is missing / the drop-in is taken by another plugin. Guarded config, fail-open. | DONE |
| 2 | Page cache invalidation | Hard Rule #7: post/comment/menu/widget/theme/term/plugin/option + every settings save + asset file deletion. Registered from `plugins_loaded`. Also fixed the UCSS hook that had been "dead" since v1.0.6. | DONE |
| 3 | Safe cache exclusions | Logged-in users, cart/WooCommerce/comment/password cookies, query strings, POST/AJAX/REST, unknown Host, `cache_exclude_pages`, meta box, `DONOTCACHEPAGE`. Off by default. | DONE |
| 4 | Cache preload (WP-Cron) | `class-bepluspb-page-cache-preload.php`, option `page_cache_preload` (off by default). The URL list comes from the site's own published content (no remote sitemap calls), only same-host URLs are requested, redirects are not followed, no cookies, stops after 5 consecutive failures, limited to 1 run per 10 minutes (prevents a purge loop), re-warms itself after every TTL. Page Cache TTL is capped at 24 hours. Test `test-page-cache-preload.php` (59 assertions). Smoke-tested on real WP (2026-11-19). | DONE |

## 1.3.0 — Page speed and usability (feature group; #6–#10 shipped in 1.3.5)

| # | Feature | Notes | Status |
|---|---|---|---|
| 5 | Critical CSS | Released in 1.3.0: the Generator runs in the admin's browser (not on the server), stores per page type, manual entry supported. Updated in 1.3.1–1.3.2. | DONE |
| 6 | Preconnect / DNS-prefetch + fetchpriority for the LCP image | Priority Images + LCP Analyzer (1.3.0), preconnect for CDN and Google Fonts, and the Resource Hints box (at most 4 preconnect / 10 dns-prefetch third-party origins, only prints `<link>`, makes no network calls; test `test-resource-hints.php`). Not yet smoke-tested on real WP. | REVIEW |
| 7 | Heartbeat control | Dashboard / Editor / Front end: keep default, reduce frequency (15–120 s) or disable (the editor can only be reduced, because the block editor depends on the script). No DB access, independent of the master switch. Test `test-heartbeat.php`. Not yet smoke-tested on real WP. | REVIEW |
| 8 | Recommended Settings upgrade (Safe / Balanced / Strong profiles, with undo) | Site-type profiles, preview, Apply/Disable and Restore (once) already existed. Added a **Safe / Balanced / Strong** level axis (`plan_for(..., $level)`); Balanced = the old plan; the builder overlay (Elementor) still wins. Test `test-recommended-levels.php`. Not yet smoke-tested on real WP. | REVIEW |
| 9 | Safe testing mode (try-out for admins only, `?bepluspb_off=1`) | Option `safe_mode_admins_only` (only admins get the optimized site, visitors see the original, Page Cache is paused and purged) and `?bepluspb_off=1` (one unoptimized request, `nocache_headers`, the page cache neither serves nor stores). The admin bar has "View without optimizations". Does not cover `.htaccess`, Object Cache, Cloudflare, Predictive Navigation, Heartbeat. Test `test-safe-testing.php`. Not yet smoke-tested on real WP. | REVIEW |
| 10 | Automatic excludes for popular plugins/themes | `BEPLUSPB_Compat`: static list (WooCommerce, Elementor, Divi, Slider Revolution, Gravity Forms + payment/CAPTCHA scripts), no network calls, merged into every Exclude box via `bepluspb_exclude_list()`; has a switch, a per-rule Skip button and a table in the Advanced tab. Test `test-compat-excludes.php` (135). Not yet smoke-tested on real WP. | REVIEW |

## 1.4.0 — Expansion and polish (feature group; #13 shipped in 1.3.5, the rest not started)

| # | Feature | Notes | Status |
|---|---|---|---|
| 11 | Database cleanup | **Do last, with its own security review.** `$wpdb->prepare()`, preview, confirmation, nonce before capability. The first version is "preview counts" only. | TODO |
| 12 | Automatic image conversion to WebP/AVIF | Check GD/Imagick, validate paths per Hard Rule #3. | TODO |
| 13 | Cloudflare: purge by URL when a post is edited | Option `cloudflare_purge_on_edit` (off by default, needs Cloudflare + zone). When a post is saved (wp-admin/REST/cron/WP-CLI, never when a visitor loads a page): purges exactly the post's URLs (+ the old URL if the slug changed, home page, posts page/CPT archive, term archives, author, feeds), batched once at `shutdown`, 30 URLs per call; more than 60 URLs purges the whole zone (at most once per minute). Test `test-cloudflare-purge-urls.php` (40). Not yet smoke-tested against real Cloudflare. | REVIEW |
| 14 | Performance dashboard | After the page cache exists. | TODO |
| 15 | Multisite + WP-CLI | | TODO |

## Checklist for every feature/release

- [ ] `php -l` the touched files
- [ ] Add a test in `tests/`; update `tests/helpers/admin-methods.txt` if methods are added/removed
- [ ] Update `CHANGELOG.md`, `BEPLUSPB_VERSION`, `readme.txt`
- [ ] `security-regression-guard` (CI) is green
- [ ] New dev-only files/folders in the root directory are added to the `rsync` exclude list in `docs/RELEASE.md`

## Decisions made

- Page cache #1–#3 were merged into 1.1.14 (opt-in, off by default) instead of waiting for 1.2.0. Milestone **1.2.0** = #4 preload + smoke test done + #1–#3 moved to `DONE` (reached 2026-11-19).
- Still split into 1.2.0 → 1.3.0 → 1.4.0. _Not yet confirmed with the project owner; if they want to merge, jump straight to 1.4.0._
- Priority: green CI → #6 (the rest), #7 (in parallel) → #8/#9 → #10 → #13/#12/#14/#15 → #11 last.

## Known limitations of Page Cache

Handled (2026-10-26, including the Vary / related-posts / CSP nonce risks): replaying PHP headers on a HIT (`.hdr` sidecar, allowlist), separate mobile cache (`wp_is_mobile()`), variants by language/currency cookie (auto-detects WPML/Polylang/WCML), automatically purging everything when a post is edited if the site has widgets/blocks that list content (Recent Posts/Comments, Archives, Calendar, Tag Cloud, Categories, Query Loop in a template part).

Remaining:
- Headers set by the **web server** are still sent by the web server itself (unrelated to the plugin). Unknown headers set by plugin PHP outside the allowlist are not replayed.
- Content that varies by other factors (IP geolocation, server-side A/B tests, a cookie-consent that changes the HTML, multi-currency plugins other than WCML) still needs the cookie to be entered in "Language / Currency Cookies" or "Bypass Cookies", or the URL to be excluded.
- Widgets that list content through custom shortcodes/PHP (outside the standard block/widget list) are not detected automatically: choose "Every cached page" under "When a Post Is Edited".
- **Themes/plugins that detect phones with their own code** (without calling `wp_is_mobile()`): Automatic mode cannot see them, choose "Always keep a separate mobile copy" (that mode sends `Vary: User-Agent` on every page → server caches such as Varnish/nginx fastcgi_cache lose hit rate).
- **"Related posts" plugins that read posts with raw SQL** (`$wpdb`) instead of `WP_Query`/`get_posts` are not observed; choose "Every cached page". Neighbour post titles in the Prev/Next buttons only update when the TTL expires or when a post is published/unpublished.
- No limit on total size/file count yet (only TTL + daily cleanup cron + blocking upper-case URLs/query strings). A separate mobile cache nearly doubles the file count.
- `phpcs`/`phpstan` cannot be run in the dev environment (composer cannot be installed) — waiting for CI. (CI error fixed in commit `9a11656`; confirm CI is green on `master` again.)

## Manual smoke test (FINISHED 2026-11-19 on real WordPress, all passed)

Checklist kept so it can be re-run when Page Cache/Delay JS is changed:

1. Turn on Cache (Dashboard) + Page Cache, save. Check that `wp-content/advanced-cache.php` (with the `BEPLUSPB_PAGE_CACHE_DROPIN` marker) and `wp-content/.bepluspb_pc.php` exist.
2. `curl -s http://site/wp-content/.bepluspb_pc.php` → the body must be empty (no JSON leaked).
3. Without `WP_CACHE`: load the home page twice anonymously → the second load has the header `X-Beplus-Page-Cache: HIT`. Add `define('WP_CACHE', true);` → still HIT (drop-in mode).
4. Log in (cookie) → no HIT; add `?s=a`, `?p=1` → no HIT; `?utm_source=x` → HIT.
5. Edit a published post → the post page + home page + archives are no longer HIT on the first load; other pages are still HIT. Publish a new post / change a menu / change a widget → all pages lose HIT.
6. An approved comment → the post page loses HIT. WooCommerce cart (cookie `woocommerce_items_in_cart`) → no HIT.
7. Delete the asset cache (Purge ALL), then open a page → CSS/JS still load (no 404).
8. Turn off Page Cache → `advanced-cache.php` and the config disappear; if another plugin owns `advanced-cache.php`, that file is not touched.
9. With Redis Object Cache on at the same time: no conflict.
10. Headers: try `add_action('send_headers', fn() => header('X-Frame-Options: SAMEORIGIN'));` → a HIT still carries the header (check with `curl -I`).
11. Mobile (Automatic): a page that does not call `wp_is_mobile()` → desktop and `curl -A 'Mozilla/5.0 (iPhone; ... Mobile/15E148)'` both HIT, **without** `Vary: User-Agent`. With a theme that calls `wp_is_mobile()` → two copies `index-d*`/`index-m*` and `Vary: User-Agent`.
12. Language/currency: with WPML/Polylang/WCML, switch language/currency and reload → correct language/currency, still HIT.
13. Add a Recent Posts widget (classic or block), edit a post → all pages lose HIT; remove the widget, edit a post → only the related page + pages listing other posts/comments lose HIT (the Page Cache card shows "Currently detected").
14. Related-posts plugin (WP_Query): edit post A → the page of post B that shows A under "related" loses HIT (there is an `index*.lst` file next to that page), pages that list nothing are still HIT.
15. CSP nonce: a security plugin with `'nonce-…'` → `curl -si` a HIT page twice: the nonce in the header and in `<script nonce=...>` match within one response and differ between the two responses.
16. Change the title of a page in the main menu → all other pages show the new name immediately (without waiting for the TTL); change the slug of a parent page → old child URLs are no longer HIT.
17. Block theme: edit the header/footer in the Site Editor (or Elementor Theme Builder) → all pages lose HIT. Submit a front-end contact form (creates a CPT record) → the cache is **not** cleared.
18. Change the domain with `wp search-replace` or `WP_HOME`/`WP_SITEURL`, open the home page twice → the second load has `X-Beplus-Page-Cache: HIT` (without visiting wp-admin).
19. Unusual cookie: `curl -H 'Cookie: pll_language=zzzz1'` with many values → no extra files created; `pll_language=vi` → has its own copy.
20. Page Cache card: the "Compatibility check" section does **not** show a yellow warning. If it does, Automatic is behaving like "Always keep a separate mobile copy" and editing a post clears the whole cache.
21. A WordPress directory containing the characters `[` or `]` (rare): Purge ALL can still delete pages.
22. Turn on "WP Maintenance Mode" (if used) → cached pages disappear immediately, visitors see the maintenance page; turn it off → normal pages return.
23. Change the logo/site icon in the Customizer or the WooCommerce currency → all pages update. An author changes their display name → the byline updates.
24. Log in with a **non-admin** account (e.g. Subscriber/Customer) → CSS/JS are minified `bepluspb-cache/...` files; log in as **admin** → original CSS/JS. When off, the Page Cache card shows no line; when on, there is one status line right below the "Enable Page Cache" box.

25. **Preload**: turn on Preload, save → after ~1–2 minutes (needs traffic or a real cron) the card shows "Preload running/finished: X of Y". `curl -I` the home page and a few posts → `X-Beplus-Page-Cache: HIT` on the very first request.
26. Preload + Purge ALL: click Purge ALL → preload runs again; pages under `/cart/`, `/checkout/`, `Page Exclusions` are **not** cached.
27. Block loopback (e.g. a firewall that stops the site calling itself) → status "stopped after repeated failed requests", no infinite loop. Turn off Preload or Page Cache → no more `bepluspb_page_cache_preload_*` events in WP-Cron (`wp cron event list`).
28. Preload does not expose personalised pages: after preload, open a page while logged in → it is not the cached copy.
29. TTL: enter 72 in "Cache Lifespan" → the box is capped at 24; save → the value left is 24 (or smaller if a smaller value was entered).
30. Preload refresh: set TTL to 1 hour, turn on Preload, wait for the run to finish → `wp cron event list` has `bepluspb_page_cache_preload_start` (≥10 minutes later). Click Purge ALL several times in a row → only one crawl per 10 minutes.
31. **Delay JS (Simple) + form**: turn on Delay JS (Simple), open a page with an AJAX form (Contact Form 7, comments, add-to-cart) in an incognito window, click submit right as the page appears → the form submits via AJAX as usual (no page reload), and only **once** even if clicked twice. The search form still navigates.
32. **Defer + Delay together**: the Console has no "X is not defined" errors; menu, slider, cart work correctly.

## Progress log

| Date | Work done |
|---|---|
| 2026-10-25 | Created the roadmap, no feature started yet. |
| 2026-10-26 | Finished the code for #1–#3 (page cache + invalidation + exclusions), standalone tests `test-page-cache-engine.php` and `test-page-cache-class.php`, CI guard, CHANGELOG, CLAUDE.md rule #8. Not yet smoke-tested on real WordPress. Version not bumped (waiting for #4 preload or a release decision). |
| 2026-10-26 | Merged #1–#3 into `master` for testing. |
| 2026-10-26 | Self-review of #1–#3, fixed 5 bugs (see CHANGELOG "Fixed"), added 20 assertions. These fixes live on branch `claude/modest-mccarthy-lheo63`, not yet in `master`. |
| 2026-10-26 | Second review: fixed duplicated/conflicting header replay in fallback mode and cookies containing a `.` not matching (+5 assertions). |
| 2026-10-26 | Handled 3 remaining limitations: header replay, mobile/language/currency variants, purge scope by site-wide widget. Engine test 162 + class test 163 assertions. On branch `claude/modest-mccarthy-lheo63`. |
| 2026-10-26 | Handled 3 risks: mobile "Automatic" (observes `wp_is_mobile`, Vary only on device-dependent pages), marking pages that list other content (observes `pre_get_posts`/`pre_get_comments`, `.lst`), rotating the CSP nonce on every HIT. Engine test 203 + class test 185 assertions; verified with 8 mutations (breaking a feature → a test fails). |
| 2026-10-26 | Third review → fixed #1–#4: limit on variant cookie values + at most 96 variants/URL (+ a bug where `$` accepted a newline), purge everything when the title/slug/parent/order of a published post changes, purge when templates/template parts/global styles/navigation/blocks/builder/forms are edited (the user must be allowed to edit posts, or WP-CLI), auto-repair the config when the site address changes. Engine test 236 + class test 242 assertions; 12 mutations all caught by tests. #5–#8 not yet fixed (glob with special characters, options/authors not hooked, observation not verified on real WP, inherent page cache risks). |
| 2026-10-26 | Fixed #5–#8: removed `glob()` (paths containing `[ ] * ?`), live verification of the observer hooks + safe fallback + skipping a page when `wp_is_mobile()` disagrees with the classification + normalised `%xx`, added option/WooCommerce/author to the cache-clearing list + a dedicated settings box, listing plugins that are skipped on a HIT, cleaning up when WP-Cron is off. Engine test 262 + class test 299 assertions; 18 mutations all caught. |
| 2026-10-27 | Removed the `cache_for_logged_in` option + the "User-Based Exclusions" card (admin sees the original files, other logged-in users get minified files; Minify starts behind the admin gate; merged the duplicated exclusion function in Minify). Removed the "Status" row from the Page Cache card: the status line sits under the enable box, hidden when off, and notices only show when needed. New test `test-page-cache-settings-ui.php` (33 assertions), 9 mutations all caught. |
| 2026-10-28 | Released 1.1.14: merged Page Cache (#1–#3), removed the logged-in CSS/JS option, fixed CI errors (phpcs/phpstan). |
| 2026-11-06 | Smoke test items 1–8 (install, basic exclusions, basic invalidation, purge, off/on) passed on real WordPress; items 9–24 not yet run. |
| 2026-11-06 | Built #4 preload (REVIEW): new class, option, UI, purge hook, uninstall, CHANGELOG, CLAUDE.md. All existing tests still pass. Smoke tests #25–#28 below needed. |
| 2026-11-06 | Reviewed #1–#4, fixed 3 points: TTL capped at 24h (nonce), preload re-warms itself after the TTL, rate limit of 1 run per 10 minutes. Added smoke tests #29–#30. |
| 2026-11-06 | Bumped version to 1.2.0 (readme, CHANGELOG, header), merged into `staging` for smoke tests #9–#30. Not yet in `master`/SVN. |
| 2026-11-06 | Roadmap review: synced with 1.1.14, re-ordered the log chronologically, settled 5 priorities (smoke test → #4 → #6 → #7 → #8). No code changes. |
| 2026-11-12 | Merged branch `claude/busy-fermi-af0fhn` (missed since 2026-10-22) into `staging`: Delay JS (Simple) holds form submits until the script has finished running, does not delay scripts needed by an inline 'after', Defer/Delay notes. Post-merge review also fixed: clicking twice submitted the form twice, a form with a field named `submit` could not be submitted in browsers without `requestSubmit()`, Defer made a dependency run after the script that needs it. New test `test-delay-js-inline-after-deps.php`. Smoke tests #31–#32 needed. |
| 2026-11-19 | Smoke tests on real WordPress finished and passed: Page Cache #9–#30, Delay JS #31–#32, Object Cache O1–O5, and the 1.3.x features (Critical CSS Generator, Self-host Google Fonts, HTML lazy load, Priority Images). #1–#5 moved to `DONE`, #6 to `DOING`. Synced the roadmap with 1.3.4. Next: confirm CI is green on `master`, the rest of #6, #7, #8/#9, #10. |
| 2026-11-19 | Built #7 Heartbeat control and the rest of #6 (Resource Hints) under `[Unreleased]` (version not bumped, planned for 1.3.5). New tests `test-heartbeat.php` (39) and `test-resource-hints.php` (53); all existing tests still pass. Smoke tests H1–H6 below needed. |
| 2026-11-19 | Built #8 (Safe/Balanced/Strong levels for Recommended Settings) and #9 (Safe Testing + `?bepluspb_off=1`) under `[Unreleased]`. New tests `test-recommended-levels.php` (60) and `test-safe-testing.php` (37); all existing tests still pass; 5 mutations all caught. Smoke tests S1–S6 below needed. |
| 2026-11-19 | Built #10 (Automatic Exclusions) under `[Unreleased]`: class `BEPLUSPB_Compat`, function `bepluspb_exclude_list()` replacing 11 direct reads of the Exclude boxes, a card in the Advanced tab. All tests pass (8 old tests gained `tests/helpers/exclude-list.php`); 5 mutations all caught. Smoke tests A1–A5 below needed. |
| 2026-11-19 | Built #13 (Cloudflare purge by URL when a post is edited) under `[Unreleased]`; updated the `class-bepluspb-cloudflare.php` description in CLAUDE.md (no longer "admin button only", still does not run when a visitor loads a page). All tests pass, 5 mutations all caught. Smoke tests C1–C4 below needed. |
| 2026-11-19 | Bumped version to 1.3.5 (header, `BEPLUSPB_VERSION`, readme Stable tag/Changelog/Upgrade Notice, CHANGELOG), merged into `staging` for H/S/A/C smoke tests. Not yet in `master`/SVN. |
| 2026-11-19 | Dashboard → Recommended Settings: the Active/Inactive switch sits right in the "Exact changes before save" table (only the options the plan and level need to change), saved via AJAX (`handle_ajax_toggle_recommended`), in 1.3.5. Test `test-recommended-toggles.php` (66), 5 mutations all caught. Smoke tests T1–T3 below needed. |
| 2026-11-19 | Smoke test T1 found the switch not calling AJAX: suspected `admin.js?ver=1.3.5` was cached (every 1.3.5 build had the same `ver`). Fix: `bepluspb_asset_version()` (version + filemtime) for admin.js/css/adminbar.js; the switch renders `disabled` and is only unlocked by JS. Verified with Chromium + the real PHP handler (the new script runs, the old script keeps the switch locked). |
| 2026-11-30 | Compared the roadmap with the repo: `master` is already at 1.3.5 (`staging` merged), 70/70 tests pass, #11/#12/#14/#15 have no code, #6–#10 and #13 are still `REVIEW` awaiting smoke tests. Updated the top of the file and the milestone names. |
| 2026-11-30 | Code review and fixes: Redis timeout, `users`/`site-transient` groups always non-persistent, the AJAX switch no longer resets default-on options, uninstall (ucss, multisite, no WP_Filesystem), `.htaccess` (immutable, setIfEmpty), drop-in nits. Bumped version to 1.3.6, drop-in build `bepluspb-1.3.6-20261130b` (Install Drop-in again needed). Smoke tests needed: turn off Redis then load a page, turn on the Recommended switch on a site upgraded from 1.3.4, uninstall the plugin on multisite. |
| 2026-12-09 | Progress review (no code changes since 1.3.6): 5 items `DONE` (#1–#5), 6 `REVIEW` (#6–#10, #13), 4 `TODO` (#11, #12, #14, #15). Synced the header: 1.3.6 is in `master`. Open: confirm CI green on `master`, run smoke tests H/S/A/T (+ the three 1.3.6 checks), C1–C4 when a real Cloudflare zone is available. Suggested next: #15, #14, #12, then #11 last. |
| 2026-12-09 | Fixes (folded into the single release 1.3.7) from live testing on an Elementor/XStore site (no roadmap item changed): Status tab no longer flags Elementor; Critical CSS Generator (250 KB limit, stored as ASCII so the serialized option survives the database charset, verified save); Cloudflare tab (every button said "Request failed" because of an undeclared `onSuccess`; Test Connection did not keep the zone because `sanitize_options()` overwrote it); Delay JS: libraries and inline data of excluded scripts, XStore rule, Advanced delay no longer excludes Elementor/XStore. Smoke tests of these on the live site still to confirm; the interim builds 1.3.7–1.3.18 used for testing were never published. |

## Remaining items from the third review

All #1–#8 are handled (see the log). What remains is inherent to every page cache and is already shown on the settings screen:

- On a HIT, other plugins' code does not run: firewalls/IP blocking, maintenance mode, age-gates, newly added redirects, server-side view counters. The settings screen lists active plugins in this group; maintenance mode and other settings use the "Extra Settings That Clear the Cache" box.
- Observing `pre_get_posts` does not see plugins that read posts with raw SQL (`$wpdb`): choose "Every cached page". Neighbour post titles in Prev/Next only update when the TTL expires or when a post is published/unpublished.
- Smoke tests on real WordPress passed (2026-11-19).

## Smoke test: Object Cache drop-in when the config is off/missing (branch `claude/fix-oc-dropin-fatal`) — PASSED 2026-11-19

The automated test uses a fake core `cache.php`; O1–O5 were run on real WordPress.

- **O1** Site running the OLD drop-in build (1.2.0 before the fix): open the Object Cache tab → a yellow warning "older Beplus build". Click Install Drop-in → the warning disappears, Object Cache still connects to Redis (`wp_using_ext_object_cache()` = true, `bepluspb:*` keys in Redis).
- **O2** Untick "Enable Object Cache", save → the site and wp-admin still load (HTTP 200, no `Cannot redeclare` in `debug.log`). Site Health no longer reports a persistent object cache; transients are back in the options table.
- **O3** Manually delete `wp-content/.bepluspb_oc.php` while the NEW drop-in is installed → the site still loads, WordPress's default cache works.
- **O4** OLD drop-in installed, untick Enable and save → the old drop-in is removed automatically (the `object-cache.php` file disappears), the site does not die. If `wp-content` is not writable: saving reports an error, the config is NOT written as off.
- **O5** Uninstall the plugin (Delete) while the drop-in is still installed → `object-cache.php` and `.bepluspb_oc.php` both disappear; if the drop-in cannot be removed, the config is kept.

## Smoke test: Heartbeat Control and Resource Hints (not yet run)

- **H1** Dashboard = Reduce, interval 120: open `index.php`, DevTools → Network, filter `admin-ajax.php`, one `action=heartbeat` request about every 120 s (default is ~60 s).
- **H2** Dashboard = Disable: no more `heartbeat` requests on `index.php`, `plugins.php`; no JS errors in the Console. Open a post in the editor (Gutenberg and Classic): the editor still loads, can still save, autosave and post locking still work.
- **H3** Editor = Reduce: heartbeat requests are less frequent in the editor; Site Editor, Widgets, Customizer still open normally. The Editor box has no Disable option.
- **H4** Front end = Disable: `view-source` of the home page while logged in as admin no longer contains `heartbeat.min.js`; the site's cart/AJAX forms still work. The Customizer preview still works.
- **H5** Turn on Heartbeat while the master switch (Cache) is off: it still takes effect.
- **H6** Resource Hints: enter `https://fonts.example.com crossorigin`, one invalid line (`javascript:x`), 6 dns-prefetch lines → save: a yellow warning lists the dropped lines, `view-source` (logged out) has exactly the right `<link rel="preconnect"…>`/`dns-prefetch` tags at the top of `<head>`, with no duplicates of the Google Fonts/CDN preconnects; with Page Cache on, the cached page after saving has the new tags.

## Smoke test: Safe Testing, `?bepluspb_off` and Recommended levels (not yet run)

- **S1** Dashboard → Recommended Settings: choose Safe/Balanced/Strong, click Preview: the change table differs per level; Apply, then Restore Previous Settings returns the exact old values (including `css_non_blocking`, `js_delay`). Elementor site: Strong does not turn on Delay JS / Non-Render-Blocking CSS.
- **S2** Strong on a real blog site: browse a few pages (menu, slider, form), no Console errors, no FOUC. If there are any, record them so the Strong level can be adjusted.
- **S3** Turn on Safe Testing, save: `advanced-cache.php` and `.bepluspb_pc.php` disappear, cached pages are purged. Incognito window: the original page (unminified CSS/JS, no `bepluspb-cache/`). Log in as admin: the optimized page. The admin bar shows "(Safe Testing)".
- **S4** Turn off Safe Testing, save: Page Cache works again (HIT after the second load), visitors see the optimized page.
- **S5** `?bepluspb_off=1` (anonymous and admin): the original page, no-cache headers (`Cache-Control: no-cache`), no `X-Beplus-Page-Cache: HIT`; removing the parameter returns the optimized/HIT version. The "View without optimizations" button on the admin bar has the right URL, and "Back to the optimized page" goes back.
- **S6** Safe Testing + Cloudflare/CDN: confirm the CDN does not rewrite URLs for visitors during testing.

## Smoke test: Automatic Exclusions (not yet run)

- **A1** Site with WooCommerce + Delay JS (Simple and Advanced) + Defer: `view-source` of a product page: the `woocommerce/assets/js/…` scripts have no `defer`/`data-bepluspb-delay`/placeholder; other scripts are still delayed/deferred. Add to cart, update the cart, checkout work correctly as soon as the page loads.
- **A2** WooCommerce with renamed/translated page slugs (e.g. `/panier/`): the cart/checkout/account pages have no `X-Beplus-Page-Cache: HIT` and no file in `wp-content/cache/`. Set the Shop page as the home page: the home page is **still** cached (the whole site is not excluded).
- **A3** Elementor: CSS `uploads/elementor/css/…` and `elementor/assets/css/…` stay render-blocking when Non-Render-Blocking CSS is on (no FOUC); Elementor JS is not delayed. Divi / Slider Revolution / Gravity Forms: forms and sliders work with Delay + Defer + Minify on.
- **A4** Advanced tab → Automatic Exclusions: rules show "Found, applied" / "Not found" correctly; tick Skip WooCommerce, save → Woo scripts are deferred/delayed again; untick "Exclude automatically" → every rule shows "Found, not applied". Your own Exclude JS/CSS/Pages boxes are unchanged.
- **A5** Stripe/PayPal/reCAPTCHA: a page with a CAPTCHA or payment button, Delay JS on, submit the form right after the page loads → the CAPTCHA/payment works.

## Smoke test: Cloudflare purge by URL (not yet run, needs a real Cloudflare zone with Cache Everything)

- **C1** Turn on Cloudflare + Test Connection + "Purge Edited Pages", save. Edit and update a published post: `curl -I` the post URL, the home page, and the post's category archive → `CF-Cache-Status: MISS/EXPIRED` on the first load (purged), other pages are still `HIT`. Below the checkbox there is a line "Last automatic purge … succeeded".
- **C2** Change the slug of a published post: the old URL is also no longer cached; move a post to the trash: the original URL (without `__trashed`) is no longer cached.
- **C3** Edit a draft, a draft autosave, a revision: no request reaches Cloudflare (Cloudflare Network/log). A scheduled post reaching its publish time: purged (via WP-Cron).
- **C4** Bulk Edit of more than 60 posts: the zone is purged once; do it again within 1 minute → the "Last automatic purge" line reports it was skipped. Wrong token: the line reports failed, no page error, the token is not exposed anywhere.

## Smoke test: per-option switches in Recommended Settings (not yet run)

- **T1** Dashboard → "Exact changes before save": every row has a switch (changing the level/profile changes the list of rows; the Predictive Navigation mode row has no switch); toggle a few switches (Lazy Load, Minify HTML): the Active/Inactive label changes immediately, "Saved." appears, F5 keeps the state; the Settings page of the matching tab shows the right checkbox. Other options are unchanged (compare `wp option get bepluspb_settings`).
- **T2** Browser Caching: turn on → a `# BEGIN Beplus…` block appears in `.htaccess`, turn off → it disappears, the rest of the file is untouched. Make `.htaccess` read-only → turning on reports an error and the switch flips back by itself.
- **T3** Network error (DevTools → Offline) while turning on Delay JS: the switch flips back and shows an error. With Page Cache on, toggling a switch purges the cached pages (the next load is not a HIT).
