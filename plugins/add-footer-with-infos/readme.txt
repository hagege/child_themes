=== Add footer with infos ===
Contributors: hage
Tags: shortcode, footer, events, links, photo-credit
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.6.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Adds configurable footer links and photo credits to posts and supported event content.

== Description ==

Add footer with infos adds an optional footer containing a featured-image photo credit, an external link, an internal tag link, and an event-category link. Configure these values in the **Footer links** metabox or use the shortcode `[fuss]`. Metabox values take precedence over corresponding shortcode attributes. When a post has saved footer values and does not already contain `[fuss]`, the footer is appended automatically on eligible singular content.

The `[fuss]` shortcode is retained for backward compatibility with earlier implementations. This plugin registers its shortcode late but does not remove another plugin's shortcode registration; if another plugin registers `[fuss]` later, normal WordPress shortcode registration order applies. The legacy CSS wrapper class `fuss-bereich` is also retained alongside the new `afwi-footer` class for theme compatibility.

Shortcode attributes:

* `link` — external website URL (HTTP or HTTPS only).
* `il` — internal tag slug or path, for example `news` or `tag/news/`; links remain on the current site.
* `vl` — event-category slug or name.

A featured image's alt text is shown as the photo credit. If it is blank, the default “Photo: event organizer” is used for event post types. If alt text has no recognizable photo-credit label such as “Photo:” or “Credit:”, the default credit is appended. On regular posts, the credit is omitted if there is no featured image, unless enabled with the `afwi_default_photo_credit` filter. This does not change the featured image's alt text.

== Eventward compatibility and configuration ==

Eventward is the intended event integration. By default, the plugin detects registered post types among `eventward_event`, `eventward`, `event`, `events`, and `tribe_events`, and uses the registered `eventward_category` taxonomy. It checks that post types/taxonomies exist before using them; unavailable taxonomy means category controls/links are not offered. The event overview path defaults to `/events/`.

These filters allow site-specific configuration:

* `afwi_event_post_types` — filter the list of supported event post types. Return registered post type names.
* `afwi_event_taxonomy` — filter the category taxonomy name. The returned taxonomy must exist.
* `afwi_events_overview_path` — change the overview path, relative to the site root; default `events`.
* `afwi_event_query_args` — filter the query arguments used for category URLs. Defaults are `ew_view=photo` and `ew_cat=<term-slug>`.
* `afwi_default_metabox_context` — set the default metabox position to `side` or `normal`. The old `FUSS_METABOX_CONTEXT` constant is honored as the filter's initial value.
* `afwi_default_photo_credit` — enable or disable the default credit in applicable cases; defaults to enabled for event post types and disabled for regular posts without a featured image.

The old `fuss_events_overview_path` filter remains supported for compatibility and is deprecated in favor of `afwi_events_overview_path`.

== Installation ==

1. Upload the plugin directory to `/wp-content/plugins/` or install it using the WordPress Plugins screen.
2. Activate **Add footer with infos** from the Plugins screen.
3. Edit a post or supported event and set values in the **Footer links** metabox.
4. Alternatively, add `[fuss]` to content. Example: `[fuss link="https://example.com" il="tag/news/" vl="community"]`.
5. Choose the metabox position in your profile or use the switch in the metabox. The switch reloads the editor; save first to avoid losing unsaved Gutenberg changes.

== Frequently Asked Questions ==

= Does the plugin require a shortcode? =

No. When metabox values are saved, eligible singular content receives the footer automatically unless the content includes `[fuss]`. The shortcode remains available for manual placement.

= Which event plugin does it support? =

Eventward is the intended dependency/integration. By default, the plugin looks for its registered event post type and `eventward_category` taxonomy, along with several legacy/common event post-type names. Filters documented above allow different registered event types, taxonomy, overview path, and query arguments.

= How are photo credits generated? =

The plugin reads the featured image's alt text. It displays that text and appends “Photo: event organizer” when no recognizable credit label is present; an empty alt text gets the default credit. For regular posts with no featured image, no credit is displayed by default. Event post types retain the default credit even without a featured image. Enable `afwi_default_photo_credit` to adjust the default behavior.

= Where does the plugin store data? =

Footer values are stored as post meta (`_afwi_link`, `_afwi_il`, `_afwi_vl`). Metabox placement is stored in user meta (`afwi_metabox_context`). Existing values under `_fuss_link`, `_fuss_il`, `_fuss_vl`, and `fuss_metabox_context` are read as fallbacks and are not migrated automatically. Saving changed fields writes the new keys and clears corresponding legacy keys when a field is cleared.

= What happens on uninstall? =

Uninstall preserves plugin data by default. Data is deleted only when `AFWI_REMOVE_DATA_ON_UNINSTALL` is defined as true, or when the `afwi_remove_data_on_uninstall` filter returns true. An opted-in cleanup removes this plugin's current and legacy post-meta fields and metabox-position user-meta preferences.

= Does the plugin contact external services? =

No. It does not transmit personal data to the plugin author or use external services. Links to external websites are only rendered when configured by the site owner.

= How do I change the metabox location? =

Use the switch at the top of the metabox or choose a location in your user profile. The default is the sidebar. Switching from the metabox reloads the editor, so save unsaved changes first.

== CSS classes ==

Frontend wrapper: `afwi-footer` (also includes legacy `fuss-bereich`). Inner classes: `afwi-photo-info`, `afwi-notice`, `afwi-link`, `afwi-internal-link`, and `afwi-event-link`. The metabox adds `afwi-switch`, `afwi-reload-note`, `afwi-field-description`, and `afwi-taxonomy-warning` to relevant admin elements. These class names can be targeted by theme/plugin CSS; markup may evolve between releases.

== Upgrade Notice ==

= 0.6.1 =
* Added the terms 'graphics' and 'grafik' to the list

= 0.6 =

Metadata is now written under the `afwi_` prefix. Existing values under the old `fuss_` metadata keys remain readable; no automatic migration is performed. The `[fuss]` shortcode remains available.

== Changelog ==

= 0.6 =
* Prepared plugin metadata and documentation for WordPress.org submission.
* Replaced generic internal identifiers with the `afwi_` prefix while retaining `[fuss]`, legacy meta reads, legacy overview-path filter support, and the legacy `fuss-bereich` class.
* Added configurable Eventward post types, taxonomy, overview path, and query arguments.
* Added HTTP/HTTPS-only link validation, registered post meta, safer content handling, and post-bound nonce checks for metabox position changes.
* Preserved user/post data by default on uninstall, with explicit opt-in cleanup.

= 0.5 =
* Initial release of configurable footer output, metabox settings, photo credits, and event-category links.
