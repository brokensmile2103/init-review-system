=== Init Review System – Reactions, Multi-Criteria, Guest-Friendly ===
Contributors: brokensmile.2103
Tags: review, rating, vote, reaction, schema
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.7
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Fast 5-star + multi-criteria reviews with schema, REST API, Block Editor & Abilities API support, emoji reactions, and localStorage voting.

== Description ==

**Init Review System** adds a clean and customizable 5-star rating system to your WordPress site. Votes are stored via REST API, tracked with `localStorage`, and the average score is auto-calculated and optionally displayed with schema markup.

Built to be lightweight, developer-friendly, and easy to integrate into any theme or custom UI. Now with **multi-criteria reviews**, an **emoji reactions system** for richer user interaction, native **Block Editor** support, and read-only **Abilities API** integration for WordPress 6.9+.

This plugin is part of the [Init Plugin Suite](https://en.inithtml.com/init-plugin-suite-minimalist-powerful-and-free-wordpress-plugins/) — a collection of minimalist, fast, and developer-focused tools for WordPress.

GitHub repository: [https://github.com/brokensmile2103/init-review-system](https://github.com/brokensmile2103/init-review-system)

**Highlights:**

- **NEW: Block Editor (Gutenberg) support** — 4 blocks, one per shortcode
- **NEW: Abilities API support (WordPress 6.9+)** — 3 read-only abilities
- 5-star voting via frontend
- Multi-criteria review support, with replies
- Emoji Reactions with Login Enforcement
- Average score display
- Optional login requirement
- Optional strict IP checking
- REST API for vote submission
- JSON-LD schema for SEO
- Works with any post type
- Minimal, theme-friendly UI

== Features ==

- Block Editor (Gutenberg) blocks: Review Score, Review Widget, Review Criteria, Reactions Bar — each with a live server-side preview in the editor
- Abilities API (WordPress 6.9+): review score, criteria reviews, and reactions summary exposed as discoverable, executable abilities via `wp_get_abilities()` and the `wp-abilities/v1` REST namespace
- 5-star rating system
- Multi-criteria review scoring (up to 5 custom criteria)
- Replies to multi-criteria reviews: members, authors and the site team can answer a review. Choose who can reply, or turn it off
- Emoji-based reactions bar with live counts (requires login)
- REST API endpoint for reactions: `/wp-json/initrsys/v1/reactions/toggle`
- Reactions stored in both post meta and dedicated user↔post mapping table
- Accessibility-ready with `aria-pressed` + `aria-live` updates
- Shortcode-based integration
- Auto-insert blocks before/after content or comments
- Optional login + IP check to prevent abuse
- REST API endpoint: `/wp-json/initrsys/v1/vote`
- Developer filters and extensible architecture
- No jQuery, only minimal assets loaded when needed

== Block Editor (Gutenberg) ==

Four dynamic blocks are available under their own **Init Review System** category in the block inserter — no shortcodes needed if you prefer working entirely in the editor:

- **Review Score** — equivalent to `[init_review_score]`
- **Review Widget** — equivalent to `[init_review_system]`
- **Review Criteria** — equivalent to `[init_review_criteria]`
- **Reactions Bar** — equivalent to `[init_reactions]`

Each block shares the exact same rendering code as its shortcode, so switching between the Block Editor and shortcodes never changes the output. Block settings map directly to shortcode attributes, and a live preview (via `wp.serverSideRender`) is shown right in the editor as you configure it.

== Abilities API (WordPress 6.9+) ==

On WordPress 6.9 and above, Init Review System registers three read-only abilities under the `init-review-system` category:

- `init-review-system/get-review-score` — average score and vote count for a post
- `init-review-system/get-criteria-reviews` — criteria breakdown and a page of written reviews for a post
- `init-review-system/get-reactions-summary` — emoji reaction counts for a post

These are discoverable and executable via PHP (`wp_get_abilities()`), and — for sites that opt into exposing it — the `wp-abilities/v1` REST namespace. Actions that write data (voting, submitting a review, toggling a reaction) are intentionally **not** exposed as abilities, since an ability can be discovered and invoked directly by an AI agent or automation tool — voting/reviewing/reacting on a visitor's behalf should never happen without the visitor's own, in-context action. This integration is fully optional: on WordPress versions older than 6.9, it silently does nothing and the rest of the plugin is unaffected.

== Usage ==

=== [init_review_system] ===
Displays interactive 5-star voting block.

Attributes:
- `id`: Post ID (default: current post)
- `class`: Custom CSS class
- `schema`: `true|false` – Output JSON-LD schema markup

=== [init_review_score] ===
Displays average score (read-only).

Attributes:
- `id`: Post ID (default: current post)
- `icon`: `true|false` – Show star icon (default: false)
- `sub`: `true|false` – Show `/5` subtext (default: true)
- `show_count`: `true|false` – Show the vote count (default: false)
- `class`: Custom CSS class (multiple classes separated by spaces are supported)
- `hide_if_empty`: `true|false` – Hide if no reviews (default: false)

=== [init_review_criteria] ===
Displays multi-criteria review block.

Attributes:
- `id`: Post ID (default: current post)
- `class`: Custom CSS class
- `schema`: `true|false` – Output schema markup (default: false)
- `per_page`: Number of reviews to show (default: 0 = all)
- `paged`: Current review page number (default: 1)

=== [init_reactions] ===
Displays emoji reactions bar under a post.

Attributes:
- `id`: Post ID (default: current post)
- `class`: Custom CSS class
- `require_login`: Always true (login required)

== Filters for Developers ==

This plugin provides filters and actions to let developers customize auto-insert behavior, schema output, review permissions, and REST API logic.

**`init_plugin_suite_review_system_auto_insert_enabled_score`**
Enable or disable automatic score output (before/after content).
**Applies to:** Frontend filter
**Params:** `bool $enabled`, `string $position`, `string $post_type`

**`init_plugin_suite_review_system_auto_insert_enabled_vote`**
Enable or disable automatic voting block insertion.
**Applies to:** Frontend filter
**Params:** `bool $enabled`, `string $position`, `string $post_type`

**`init_plugin_suite_review_system_default_score_shortcode`**
Change the default shortcode used for score auto-insertion.
**Applies to:** Frontend
**Params:** `string $shortcode`

**`init_plugin_suite_review_system_default_vote_shortcode`**
Change the default shortcode used for voting block auto-insertion.
**Applies to:** Frontend
**Params:** `string $shortcode`

**`init_plugin_suite_review_system_require_login`**
Force login for submitting reviews, even if disabled in settings.
**Applies to:** REST `/submit-criteria-review`
**Params:** `bool $require_login`

**`init_plugin_suite_review_system_min_len_for_ws_check`**
Adjust minimum length threshold for triggering no-whitespace check.
**Applies to:** Backend + JS precheck
**Params:** `int $threshold` (default `20`)

**`init_plugin_suite_review_system_repetition_threshold`**
Adjust repetition threshold for detecting excessive word repetition.
**Applies to:** Backend + JS precheck
**Params:** `int $threshold` (default `8`)

**`init_plugin_suite_review_system_schema_type`**
Customize schema.org type (e.g., `Book`, `Product`, `Course`).
**Applies to:** Shortcode output
**Params:** `string $type`, `string $post_type`

**`init_plugin_suite_review_system_schema_data`**
Modify JSON-LD schema output array.
**Applies to:** Shortcode output
**Params:** `array $data`, `int $post_id`, `string $schema_type`

**`init_plugin_suite_review_system_after_vote`**
Run custom logic after a single-star vote is submitted.
**Applies to:** REST `/vote`
**Params:** `int $post_id`, `float $score`, `float $avg_score`, `int $total_votes`, `float $weighted_score`, `int $user_id` (since 2.0.6, `0` for guests)

**`init_plugin_suite_review_system_vote_changed`** *(action, since 2.0.6)*
Fires after a logged-in member changes an earlier star vote. `after_vote` only fires for new votes.
**Applies to:** REST `/vote`, `init_plugin_suite_review_system_add_vote()`
**Params:** `int $post_id`, `float $score`, `float $previous`, `float $avg_score`, `int $total_votes`, `int $user_id`

**`init_plugin_suite_review_system_after_criteria_review`**
Trigger custom logic after a multi-criteria review is submitted.
**Applies to:** REST `/submit-criteria-review`
**Params:** `int $post_id`, `int $user_id`, `float $avg_score`, `string $review_content`, `array $scores`

**`init_plugin_suite_review_system_get_reaction_types`**
Customize available reaction types (labels + emojis).
**Applies to:** Reactions system
**Params:** `array $types`

**`init_plugin_suite_review_system_reaction_meta_key`**
Customize the meta key used for storing reaction counts.
**Applies to:** Reaction counts storage
**Params:** `string $meta_key`, `string $rx_key`

**`init_plugin_suite_review_system_criteria`**
Override the criteria list for a specific post. Since 2.0.1 applies to both the `[init_review_criteria]` display and the REST API.
**Applies to:** Criteria display, REST API, abilities
**Params:** `array|null $criteria`, `int $post_id`

**`init_plugin_suite_review_system_can_view_post`** *(since 2.0.1)*
Decide whether the current visitor may read/submit review data for a post. By default: publicly viewable posts, or posts the user can `read_post`.
**Applies to:** REST API, abilities
**Params:** `bool $can_view`, `WP_Post $post`

**`init_plugin_suite_review_system_client_ip`** *(since 2.0.1)*
Override the detected client IP used by the strict IP check (e.g. only trust the header set by your own reverse proxy).
**Applies to:** Strict IP check
**Params:** `string $ip`

**`init_plugin_suite_review_system_enqueue_style`** *(since 2.0.1)*
Return `false` to stop the main front-end stylesheet from being loaded on every page (if you load it yourself).
**Applies to:** Frontend
**Params:** `bool $enqueue` (default `true`)

**`init_plugin_suite_review_system_after_admin_review_action`** *(action, since 2.0.1)*
Fires after an admin approves, rejects, or deletes reviews (single or bulk).
**Params:** `string $action`, `int[] $review_ids`, `int $affected_rows`

**`init_plugin_suite_review_system_reply_mode`** *(since 2.0.7)*
Who can reply to reviews: `members`, `team` or `off`.
**Params:** `string $mode`

**`init_plugin_suite_review_system_can_reply`** *(since 2.0.7)*
Allow or refuse a member to reply to one review.
**Params:** `bool $can`, `array $review`, `int $user_id`

**`init_plugin_suite_review_system_pre_add_reply`** *(since 2.0.7)*
Return a `WP_Error` to refuse a reply before it is saved.
**Params:** `null|WP_Error $error`, `array $review`, `string $content`, `int $user_id`

**`init_plugin_suite_review_system_reply_limits`**, **`init_plugin_suite_review_system_reply_max_length`** *(since 2.0.7)*
Seconds between two replies and replies per hour (default `10` and `30`, no limit for the site team and the author of the post), and characters per reply (default `1000`).

**`init_plugin_suite_review_system_reply_added`**, **`init_plugin_suite_review_system_reply_updated`**, **`init_plugin_suite_review_system_replies_deleted`** *(actions, since 2.0.7)*
Fire after a reply is added (`array $reply`, `array $review`), edited (`array $reply`) or deleted (`array[] $replies`). Use the first one to notify the reviewer.

**REST API for replies** *(since 2.0.7)*
`GET /wp-json/initrsys/v1/review-replies?review_id=1&after=0`, `POST /review-replies` (`review_id`, `content`), `POST /review-replies/{id}` (`content`), `DELETE /review-replies/{id}`.

**JavaScript events**
Since 2.0.7, on `document`: `init-review-system:login-required` (cancelable, a visitor pressed Reply), `init-review-system:reply-form` (a reply box has opened) and `init-review-system:replies-updated`.
Dispatch `init-review-system:criteria-loaded` on `document` after injecting review markup via AJAX (safe to fire multiple times). Since 2.0.1, dispatch `init-review-system:reactions-loaded` (or call `window.initReviewSystemReactions()`) after injecting a reactions bar.

**`init_plugin_suite_review_system_ttl`**
Set TTL (in seconds) for object cache on review queries. Defaults to `300` (5 minutes) since 1.19. Return `0` to disable caching entirely, or any other value to change the duration. Cache is stored via `wp_cache_set` with group `init_review_system` and is automatically invalidated on new review submission and on admin approve/reject/delete.
**Applies to:** REST get reviews, get total reviews
**Params:** `int $ttl` (default `300`, i.e. `5 * MINUTE_IN_SECONDS`)

== Screenshots ==

1. **Plugin Settings Page** – Configure general options like login requirement, IP restriction, auto-display position, and up to 5 custom criteria fields.
2. **Single-Star Rating Display** – Star-based rating shown on a post with average score and vote count.
3. **Multi-Criteria Review Display** – Frontend layout showing score breakdown per criteria and full user review content.
4. **Reactions Bar** – Emoji-based reactions under the post, showing total counts, current user reaction highlight, and requiring login to interact.

== Installation ==

1. Upload plugin to `/wp-content/plugins/`
2. Activate via Plugins menu
3. Go to **Review System** in the admin menu to configure options

== FAQ ==

= Is login required to vote? =
Not by default. You can enable it in plugin settings.

= Does it support IP protection? =
Yes. You can enable strict IP check to prevent duplicate votes.

= Can I use this with custom post types? =
Yes, it works with any post type that uses `the_content()` or `comment_form()`.

= Does it support multi-criteria reviews? =
Yes. You can define up to 5 custom criteria and show them using the provided shortcode.

= Can I reply to reviews? =
Yes, since 2.0.7. Every logged-in member can reply by default. Under **Review System → Settings → Replies to reviews** you can limit it to the site team and the author of the post, or turn it off. You can also reply from **Manage Reviews → Replies**. Replies never change the scores.

= I use my own review-item.php template. How do I show replies? =
Add this line where the replies should appear: `echo init_plugin_suite_review_system_render_replies( $review );`. The look can be changed with your own `review-replies.php` and `review-reply.php` in the `init-review-system` folder of your theme.

= Does it support 10-star ratings? =
No. The plugin currently supports only a 5-star scale.

== Changelog ==

= 2.0.7 – December 26, 2026 =
- **New:** replies to multi-criteria reviews. Every logged-in member can reply by default. In Settings → Replies to reviews you can keep it for the site team and the author of the post, or turn it off
- **New:** labels next to the name show the author of the post, the site team and the person who wrote the review
- **New:** members edit and delete their own replies. Each review shows the first replies, the others load with one press
- **New:** Manage Reviews → Replies: read, search, reply and delete. The list of reviews shows how many replies each one has
- **New:** a link to a reply opens the right place, even when the reply is behind "Show more replies"
- **Moderation:** replies use your banned words and phrases, need an account, and have a limit on how fast a member can post
- **Privacy:** replies are included in Export Personal Data and lose the name of the member with Erase Personal Data and on account deletion. The suggested privacy policy text is updated
- **Performance:** the script and style load only on pages with multi-criteria reviews. Sites without replies get no extra queries
- **New (developers):** table `{prefix}init_review_replies`, templates `review-replies.php` and `review-reply.php`, REST routes, filters, actions and JavaScript events for replies
- Themes with their own `review-item.php` need one line to show replies, see the FAQ
- Translations: POT file updated, Vietnamese translation updated

= 2.0.6 – December 23, 2026 =
- **New:** logged-in members now have one star vote per post, on every device. Voting again changes the earlier vote instead of adding another one. Before, the vote was only remembered in the browser, so the same member could vote again from another phone or after clearing the browser. Votes made before this update are kept in the totals
- **New:** table `{prefix}init_review_votes` (created automatically on update). Until then votes are counted as before
- **New (developers):** `init_plugin_suite_review_system_add_vote( $post_id, $score, $user_id )` and `init_plugin_suite_review_system_get_user_vote( $post_id, $user_id )`, so themes and apps can vote without going through the REST API; action `init_plugin_suite_review_system_vote_changed`; `/vote` also returns `user_score` and `changed`
- **Improved:** lists of the latest reviews of the whole site are faster on large sites, with a new index on status and date
- **Improved:** with strict IP check on, a member can still change their own vote
- **Privacy:** star votes of members are included in Export Personal Data and forgotten by Erase Personal Data, on account deletion and when the ratings of a post are reset. The suggested privacy policy text is updated
- Translations: POT file updated, Vietnamese translation updated

= 2.0.5 – December 21, 2026 =
- **Changed:** all custom icons now come from one set, **Material Symbols** by Google (Apache License 2.0): rating stars, score icon, close button and the default avatar. Sizes, colors and CSS classes are the same
- **New:** `licenses/material-symbols.txt` and a Credits section in the readme
- The reaction emojis and the star icon filters work as before

= 2.0.4 – December 11, 2026 =
- **New:** reviews and reactions now appear in Tools → Export Personal Data (post, date, status, scores, text, reaction), and Tools → Erase Personal Data handles them. Reviews stay on the post without the member's name, so post scores do not change; reactions are deleted and the post's reaction counts are recounted. Members with many reviews are handled in batches
- **Improved:** deleting an account now does the same: before, its reviews and reactions kept pointing to the deleted account
- **New:** suggested text for your privacy policy under Settings → Privacy → Policy Guide
- Developers: filters `init_plugin_suite_review_system_privacy_erase_mode` ('reviews': anonymize / delete / retain, 'reactions': delete / retain) and `init_plugin_suite_review_system_privacy_per_page`
- Translations: POT file updated, Vietnamese translation updated

= 2.0.3 – November 27, 2026 =
- **New:** review meta, like post meta and comment meta, so themes and plugins can store extra data for each review. New table `{prefix}init_review_meta` (created automatically on update) and functions `init_plugin_suite_review_system_add_review_meta()`, `_update_review_meta()`, `_get_review_meta()`, `_delete_review_meta()` and `_prime_review_meta()`, built on the WordPress Metadata API (meta type `init_review`, object cache, `added/updated/deleted_init_review_meta` hooks)
- **Improved:** review lists load the meta of all their reviews in one query, only on sites that use review meta, and a review's meta is removed when the review is deleted

= 2.0.2 – November 23, 2026 =
- **Fixed:** after a review was deleted, its author could not write a new one for the same post — the "Write a review" button stayed disabled forever. The front-end kept a permanent `localStorage` flag (`init_criteria_reviewed_{post_id}`) that was never cleared when the review disappeared. Logged-in users now rely on the server (which already knew the review was gone) and any stale flag is removed. Guests store their review ID instead of a plain flag, and it is verified with the server on page load before the button is locked
- **Fixed:** with strict IP check enabled, a guest whose review was deleted or rejected by an admin stayed blocked from reviewing that post again for 7 days. The review now remembers a hash of the guest IP (new `ip_hash` column, added automatically on update) and the IP is released from the recent list when the review is deleted or rejected (single or bulk). Reviews posted before this update cannot be released this way and simply expire after 7 days as before
- **Changed:** guests' old-format flag (`1`, without a review ID) can't be verified, so it is discarded — such guests may review again (the server-side checks still apply)
- New REST endpoint: `GET /criteria-review-status` (`post_id`, `review_id`) returns `{ "exists": true|false }` for an approved guest review

= 2.0.1 – September 26, 2026 =
- **Fixed:** the activation hook was registered from `includes/init.php` with the wrong `__FILE__`, so it never ran — tables were only created the first time an administrator opened wp-admin, and front-end requests before that could fail. Tables are now created on activation (network-wide activation creates them for every site)
- **Fixed:** the bundled translations (e.g. Vietnamese) were never loaded for PHP strings because `load_plugin_textdomain()` was missing. WordPress.org language packs still take priority
- **Fixed:** the Block Editor Vietnamese JSON translation was double UTF-8 encoded (garbled text). Regenerated with WP-CLI; `blocks-editor.js` now uses `__()` directly so its strings are extracted automatically by `wp i18n make-pot`
- **Fixed:** with strict IP check enabled, a guest whose review was rejected by moderation (banned word, repetition...) could not fix it and resubmit, because the IP was recorded before moderation. The IP is now recorded only after the review is saved
- **Fixed:** admin notices after approving/rejecting/deleting a single review were never shown (redirect happened first). Bulk actions now also redirect (no resubmission on refresh) and keep the current filters
- **Fixed:** the review management handlers ran on every admin request (including admin-ajax) and could trigger "Security check failed" for other plugins using the same `action` / `review_id` parameters. They now only run on the plugin's own page
- **Fixed:** `review-management.js` was not loaded when the admin language was not English (the page hook name depends on the translated menu title)
- **Fixed:** saving a post re-calculated `_init_review_total` from the rounded average even when nothing was changed in the Review Score metabox, slowly drifting the total (e.g. 13 → 12.99). `_init_review_weighted` is now also recalculated on manual adjustment and removed on reset
- **Fixed:** "Load more reviews" always started from page 2 even when `paged` > 1, and could show up on the last page. Double clicks no longer load the same page twice
- **Fixed:** default avatar URL contained a double slash (`assets//img`)
- **Fixed:** the delete confirmation dialog broke with translations containing quotes; review statuses in the admin list are now translated
- **Fixed:** shortcode builder translations never loaded (wrong global name), the Copy button failed on non-HTTPS admin, `[init_review_score]` offered an unsupported `schema` option (replaced by `sub`, `show_count`, `hide_if_empty`) and unchecked default-on options (e.g. `css`) were ignored
- **Security:** REST endpoints and abilities no longer expose or accept votes/reviews/reactions for draft, private, or scheduled posts to visitors who cannot read them (filterable via `init_plugin_suite_review_system_can_view_post`)
- **Improved (performance):** a vote no longer clears the site-wide average cache, which previously forced an `AVG()` over the whole postmeta table on almost every vote
- **Improved (performance):** criteria score summary uses one query instead of two and sanitizes each label once instead of once per score; admin summary stats use one query instead of three; review content is tokenized once instead of twice
- **Improved (performance):** user objects for the initial review list are primed in bulk; the review list query is skipped when there are no reviews
- **Improved:** review cache versions are time-based, so a persistent object cache evicting the version key can never revive stale entries; the site-wide review list is invalidated too
- **Improved:** reactions — no DB writes or recount when removing a reaction that does not exist; DB errors are reported instead of returning success; the reactions script data is printed once per page instead of once per bar
- **Improved (JS):** scripts initialize correctly when deferred/delayed by optimization plugins; star listeners in the review modal were bound twice; re-firing `init-review-system:criteria-loaded` no longer binds handlers twice (which could submit a review twice); blocked `localStorage` no longer breaks the script; multiple reactions bars for the same post share one summary request
- **Improved:** `[init_review_criteria]` now honors the `init_plugin_suite_review_system_criteria` filter (previously only the REST API did); `class` attributes accept multiple classes; the vote auto-insert and comment-form hooks are named functions (removable with `remove_action`)
- **Changed:** `wpmu_new_blog` (deprecated) replaced by `wp_initialize_site`; uninstall also removes the DB version option and the global average transient (review data is still kept)
- **Dev:** codebase follows WordPress Coding Standards (WPCS 3); JavaScript source files are shipped unminified-readable
- New filters: `init_plugin_suite_review_system_can_view_post`, `init_plugin_suite_review_system_client_ip`, `init_plugin_suite_review_system_enqueue_style`; new action: `init_plugin_suite_review_system_after_admin_review_action`

= 2.0.0 – August 4, 2026 =
- **New: Abilities API support (WordPress 6.9+)**: registers three read-only abilities under the `init-review-system` category — `init-review-system/get-review-score` (average score + vote count), `init-review-system/get-criteria-reviews` (criteria breakdown + a page of written reviews), and `init-review-system/get-reactions-summary` (emoji reaction counts). All three are discoverable and executable via PHP, `wp_get_abilities()`, and — when a site opts in — the `wp-abilities/v1` REST namespace. Actions that write data (vote, submit review, toggle reaction) are intentionally not exposed as abilities. Fully optional and backward-compatible: on WordPress versions older than 6.9, the integration silently does nothing
- **New: Block Editor (Gutenberg) support**: four dynamic blocks, grouped under their own **Init Review System** block category (instead of the generic "Widgets" category) — **Review Score**, **Review Widget**, **Review Criteria**, and **Reactions Bar**, matching `[init_review_score]`, `[init_review_system]`, `[init_review_criteria]`, and `[init_reactions]` respectively. Each block is registered via `block.json` (with a PHP `render.php` file wired through the `"render"` field, WP 6.1+) that calls the exact same shortcode function as its shortcode counterpart — no duplicated display logic, output always matches. The editor integration is a single, no-build-step vanilla JavaScript file using `wp.serverSideRender` for a live preview directly in the editor
- **Changed**: the four shortcode handlers were converted from anonymous closures to named functions (`init_plugin_suite_review_system_shortcode_*`) so the new blocks' `render.php` files can call them directly instead of duplicating logic. No change in shortcode behavior or output
- **Changed**: `Requires at least` raised from 5.5 to 6.9 to support the Abilities API integration. `Requires PHP` remains 7.4
- **Improved**: `/get-criteria-reviews` (REST) and `/reactions/summary` (REST) now share their core data-assembly logic with the new abilities via two internal helper functions, instead of the same query/formatting logic existing twice
- `Tested up to: 7.1`

= 1.19 – August 2, 2026 =
- **Fixed:** vote totals (`_init_review_total` / `_init_review_count`) were updated with a read-then-write pattern that could silently drop a vote when two requests landed at nearly the same time on a busy post. Now uses an atomic SQL increment so concurrent votes are never lost.
- **Fixed:** reaction counters could drift from real data for the same read-then-write reason. Reaction counts are now computed directly (COUNT) from the `init_reactions` table — the table is the single source of truth — with a 1 hour object cache. Post meta `_irs_rx_*` is kept in sync for backward compatibility (e.g. sites using it in `orderby`/`meta_query`) but is no longer authoritative.
- **Fixed:** the DB upgrade routine only ran table creation when a table was *missing*, so schema changes in new versions (like the indexes below) never reached sites that already had the plugin installed. It now always re-runs `dbDelta()`, which is additive/safe by design.
- **Fixed:** after submitting a multi-criteria review, the frontend re-computed the new overall average/breakdown with a client-side moving-average formula based on numbers snapshotted at page load — if another visitor submitted a review in the meantime, the displayed score could be briefly wrong until the page was reloaded. `/submit-criteria-review` now returns the real, freshly-queried `summary` (overall_avg/breakdown/total) and the frontend just renders it directly.
- **Changed:** `init_plugin_suite_review_system_get_reviews_by_post_id()` / `..._get_total_reviews_by_post_id()` are now cached for 5 minutes by default (was disabled by default). Still fully overridable via the `init_plugin_suite_review_system_ttl` filter (return `0` to disable). Cache is versioned per post and correctly invalidated on new review submission **and** on admin approve/reject/delete (single or bulk) — previously those admin actions modified the DB directly without clearing any cache.
- **Added:** composite indexes `(post_id, status)` and `(user_id, status)` on `init_criteria_reviews` to speed up the most common lookups on large sites.
- **Improved:** `init_plugin_suite_review_system_get_score_summary_by_post_id()` now computes the overall average with SQL `AVG()` instead of summing every row in PHP.
- **Improved:** admin review list and the `/get-criteria-reviews` REST endpoint now prime post/user object caches in bulk instead of calling `get_post()` / `get_userdata()` once per row.

= 1.18 – April 21, 2026 =
- Fixed `admin_init` running database table checks on every admin page load
- Introduced `irs_plugin_db_version` option flag to gate table checks behind a version comparison
- Table creation now only runs when stored DB version is lower than current plugin version
- Added `register_activation_hook` to handle fresh installs and multisite network activation
- Added `wpmu_new_blog` hook to provision tables automatically on new multisite subsite creation
- Added `upgrader_process_complete` hook to reset version flag after plugin update, triggering re-check on next admin load

= 1.17 – March 25, 2026 =
- Added object cache (1 hour TTL) to `init_plugin_suite_review_system_get_score_summary_by_post_id()`
- Added object cache (1 hour TTL) to `init_plugin_suite_review_system_has_user_reviewed()`
- Added object cache (1 hour TTL) to `init_plugin_suite_review_system_get_user_reaction()`
- Cache for `has_user_reviewed` and `get_user_reaction` stores sentinel values to distinguish cache miss from negative results
- Cache invalidation for score summary and has-reviewed fires on `init_plugin_suite_review_system_after_insert` action hook
- Cache invalidation for user reaction fires inside `init_plugin_suite_review_system_apply_user_reaction()` after each write

= 1.16 – March 1, 2026 =
- Fixed Load More showing wrong user avatar and display name
- Fixed post-submit review rendering hardcoded HTML incompatible with custom templates
- Added `review-item.php` as standalone overridable template
- Added `init_plugin_suite_review_system_get_criteria_by_post_id()` helper
- Added `init_plugin_suite_review_system_get_review_by_id()` helper
- REST endpoints now server-render review HTML; JS only injects, no longer builds DOM
- Removed unused `insertNewReview()` JS function

= 1.15 – February 25, 2026 =
- Added `$per_page` cap (max 100) in REST endpoint to prevent excessive data queries
- Added `init_plugin_suite_review_system_ttl` filter (default `0`) to opt-in object cache for review queries
- When TTL > 0, query results are cached via `wp_cache_set` with group `init_review_system`
- Cache invalidation can be handled via `init_plugin_suite_review_system_after_insert` action hook

= 1.14 – January 29, 2026 =
- Introduced **Bayesian Weighted Rating** for reliable ranking calculations
  - New derived meta key `_init_review_weighted` generated **on vote submission**
  - Prevents low-sample bias (e.g. 1×5★ no longer outranks 1000×4.9★)
  - Uses configurable minimum vote threshold via filter  
    `init_plugin_suite_review_system_min_votes_threshold`
- Rating architecture improvements:
  - Weighted score is calculated **on-write** (at REST endpoint), not at query time
  - Establishes clear separation between **raw data** and **ranking data**
  - Plugin now acts as the single source of truth for rating-based sorting
- Performance & stability:
  - Global average rating is cached using **transients** for cross-environment reliability
  - Automatic transient invalidation on new vote to prevent stale calculations
- Developer experience:
  - Enhanced `init_plugin_suite_review_system_after_vote` hook now passes:
    - New average score
    - Total vote count
    - Weighted ranking score
  - Fully backward compatible — no changes required for existing consumers
- No UI or frontend behavior changes
- No breaking changes to REST API responses

= 1.13 – January 19, 2026 =
- Added `.dark` modifier for `.init-reaction-bar` to support Dark Mode
- Improved visual contrast for reactions in dark environments
- Polished hover, active and disabled states in Dark Mode
- Pure CSS enhancement, no JS or logic changes

= 1.12 – November 14, 2025 =
- Added **anti–double-submit protection** to the front-end rating widget
  - New `isSubmitting` state prevents rapid multi-clicks from firing multiple requests
  - Fully compatible with both **single-click** and **double-click confirmation** modes
  - Pending hover logic (`.hovering`) remains intact with zero behavior changes
- Improved client-side stability:
  - Ensures only **one** vote request is sent at a time
  - Allows retrying when the API returns an error (non-blocking UX)
- No changes to REST API, server logic, or existing rating flow — fully backward compatible

= 1.11 – November 5, 2025 =
- Added **User Review Fetching API**
  - New function `init_plugin_suite_review_system_get_reviews_by_user_id()`
    - Supports pagination (`paged`, `per_page`) just like the post-based fetcher
    - Automatically joins with `wp_posts` to **exclude orphaned reviews**
    - Returns unserialized `criteria_scores` for direct UI rendering
- Added **Total Pages Counter for User Reviews**
  - New function `init_plugin_suite_review_system_get_total_pages_by_user_id()`
    - Counts reviews belonging to a specific user (filtered by `status`)
    - Returns the total number of pages (minimum value: `1` for UX consistency)
- Performance and internal improvements:
  - Consistent sanitization and safety (`absint()`, `max()`, typed values)
  - All SQL queries use `$wpdb->prepare()` — no unbound parameters
  - PHPCS/WPCS compliant and follows plugin prefix standard

= 1.10 – November 3, 2025 =
- Added **Admin Reset & Manual Score Adjustment Metabox**
  - Visible **only when a post already has rating data**
  - New UI: compact **stat chips** showing Avg / Votes / Total (premium-style mini cards)
  - Supports manual override: admin can set **Average (0–5)** and **Vote Count**
  - Internal logic auto-calculates `Total = Avg × Count` (rounded to 2 decimals)
  - All displayed values are fully escaped (`esc_html() / esc_attr()`) following PHPCS
  - Metabox is registered **per-post**, not globally — zero UI clutter
- Security and permissions:
  - Only users with capability `edit_others_posts` (**Editor+**) can view or interact with the metabox
  - `save_post` handler validates **nonce + capability**, protects against unauthorized POST submissions
  - Input sanitized: `sanitize_text_field( wp_unslash() )` before casting to float/int
- UX improvements:
  - No inline `<style>` tags — every style moved to inline attribute (WordPress admin standard)
  - Metabox does **not appear at all** until the first vote exists (no "empty" box)

= 1.9 – October 31, 2025 =
- Added **Double-Click Confirmation Rating** (anti-misclick mechanic)
  - New setting: `Require double-click to rate`
  - When enabled, users must click the same star **twice** to confirm rating
  - First click enters **pending state**, visually marked with `.hovering`
  - Second click submits rating and disables the block as usual
- JavaScript improvements:
  - New pending handler with auto-timeout (2.2s) — no accidental lock state
  - `.hovering` class persists across mouseleave while pending
  - Clean async state teardown ensures no ghost states
- No UI popups, no alerts — rating confirmation is **purely action-based**
- Zero breaking changes — existing rating logic untouched

= 1.8 – October 6, 2025 =
- Updated function `init_plugin_suite_review_system_get_reviews_by_post_id()`:
  - When `$post_id = 0`, orphaned reviews are now automatically excluded (posts that no longer exist across all CPTs).
- Shortcode `[init_review_criteria]` enhanced:
  - Added new attribute `paged` to control review pagination.
  - Internal call now passes `$paged` dynamically to `init_plugin_suite_review_system_get_reviews_by_post_id()`.

= 1.7 – September 13, 2025 =
- Added content moderation: banned words, banned phrases, no-whitespace, excessive repetition
- New settings: enable JS precheck (optional), manage banned words/phrases in textarea fields
- Improved modal UX: must rate all required criteria, inline error/success messages under submit button
- JavaScript updated: i18n error mapping, client-side prechecks, red outline highlight for missing scores
- CSS enhancements: `.init-review-inline-msg` for messages, `.init-review-criteria-error` for criteria validation (with dark mode support)

= 1.6 – September 2, 2025 =
- Reactions endpoint `/reactions/toggle` now **requires login**: enforced `is_user_logged_in()` and nonce validation
- Updated REST API registration: `permission_callback` for `/reactions/toggle` now only allows logged-in users
- Shortcode `[init_reactions]` updated: `require_login` is always `true`, ensuring consistent frontend behavior
- Improved JS logic: 
  - Removed guest/localStorage fallback (no more anonymous reactions)
  - Preserved initial `disabled` state for buttons; guest users always see counts but cannot interact
  - Fixed bug where guest buttons could be re-enabled after API calls
- CSS adjustments: new `.is-disabled` style keeps emoji + counts **fully visible**, while visually indicating login requirement
- Enhanced accessibility: reaction buttons now toggle `aria-pressed` accurately and support `is-active` state for current user reaction
- Code cleanup: removed obsolete guest handling code paths and simplified state management

= 1.5 – September 1, 2025 =
- Enhanced Reactions System with **total reactions counter** displayed under “What do you think?”
- Added unique `id` for total counter span (`irs-total-reactions-{post_id}`) to support JS live updates
- Updated JavaScript: total reaction count now updates instantly when users toggle reactions
- Synced UIkit theme template with total reactions output for consistent frontend display
- Added CSS styles for `.init-reaction-total` (font weight, spacing, responsive display)
- Improved accessibility: total reactions wrapped with `aria-live="polite"` for screen reader updates
- Minor code cleanups and consistency improvements

= 1.4 – August 31, 2025 =
- Introduced **Reactions System**: emoji-based reactions (👍 😄 😍 😯 😠 😢)
- Added shortcode + template for reactions bar
- Reactions stored in both post meta (counts) and dedicated `init_reactions` table (user↔post map)
- Guest-friendly: works without login (tracked via localStorage)
- Added developer filters:
  - `init_plugin_suite_review_system_get_reaction_types`
  - `init_plugin_suite_review_system_reaction_meta_key`
- Internal refactor: extracted reaction-core functions, silent table creation with `dbDelta()`

= 1.3 – August 25, 2025 =
- Restructured admin interface: moved from Settings submenu to dedicated main menu with star icon
- Added comprehensive review management system with bulk operations and filtering capabilities
- Implemented review approval workflow with pending/approved/rejected status management
- Enhanced admin dashboard with review statistics, search functionality, and pagination
- Added individual review actions: approve, reject, delete with proper nonce security
- Integrated bulk actions for managing multiple reviews simultaneously
- Created dedicated review management page with detailed review display and user information
- Improved database queries with proper prepared statements and PHPCS compliance
- Added admin-only review management scripts with proper enqueueing standards
- Refined plugin architecture for better scalability and maintainability

= 1.2 – July 27, 2025 =
- Standardized all output with `esc_html()`, `esc_attr()`, and `wp_kses()` for frontend safety
- Secured REST API endpoint with enforced login + nonce validation for logged-in users
- Added `uninstall.php` to clean up plugin options when uninstalled
- Refined UI labels and descriptions on settings page
- Improved shortcode documentation and attributes in `readme.txt`
- Enhanced multi-criteria input layout for better clarity

= 1.1 – July 11, 2025 =
- Added support for multi-criteria reviews
- New shortcode for criteria-based score display
- Separate logic and schema handling for criteria reviews
- Improved review interface and modal UX
- Refactored code to support both single and multi-criteria review paths

= 1.0 – June 28, 2025 =
- Initial release
- Shortcode `[init_review_system]` for 5-star voting block
- Shortcode `[init_review_score]` for average score display
- REST API endpoint `/wp-json/initrsys/v1/vote` with conditional login and nonce check
- Vote tracking via `localStorage` for guest users
- Optional login restriction + strict IP check using hashed IP + transient
- JSON-LD schema output using `AggregateRating`
- Auto-insert system: before/after post content or comment form
- Admin settings page with shortcode builder and control toggles
- Minimal, responsive, theme-inheriting design
- Developer-friendly: filters, actions, and reusable helpers

== Credits ==

- Icons: [Material Symbols](https://fonts.google.com/icons) by Google, Apache License 2.0 (full text in `licenses/material-symbols.txt`)

== License ==

This plugin is licensed under the GPLv2 or later.
You are free to use, modify, and distribute it under the same license.
