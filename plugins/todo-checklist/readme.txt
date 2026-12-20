=== Todo Checklist ===
Contributors: hage
Tags: checklist, list, todo
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.4.6
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Create accessible, display-only checklists in the WordPress editor.

== Description ==

Todo Checklist adds a Checklist block and nested Checklist Item blocks. Authors edit rich text, set completion state, and choose separate open/done text colors. Use the checklist item's toolbar Indent and Outdent buttons to create and rearrange nested checklists; Tab indents and Shift+Tab outdents when the move is possible. Visitors receive a semantic static list with equally sized visual markers and translated status labels; no interactive controls or front-end JavaScript are included. Status is communicated by both marker and screen-reader text, not color alone. Open and done text inherit the theme text color until a custom color is chosen; custom choices should maintain sufficient contrast against the page background.

This build-free editor script uses WordPress-provided JavaScript globals. The PHP render callbacks output item text through wp_kses_post and preserve nested list markup.

== Installation ==

1. Upload the `todo-checklist` folder to `/wp-content/plugins/`, or install the ZIP using Plugins > Add New Plugin > Upload Plugin.
2. Activate Todo Checklist from the Plugins screen.
3. Insert a Checklist block and add Checklist Item blocks. Use Indent or Tab to nest an item beneath its preceding sibling, and Outdent or Shift+Tab to move it back out.

== Frequently Asked Questions ==

= Does the front end have interactive checkboxes? =

No. The front end displays a static semantic list with visual markers and screen-reader status labels. It does not enqueue JavaScript or interactive controls.

= Can I mark items complete and choose their text colors? =

Yes. In the editor, select an item to change completion status. Select the parent Checklist block to choose open and done item text colors. When no custom color is chosen, open and done text inherit the theme text color. Use custom colors with adequate contrast for your theme.

= Can a checklist item contain a sub-list? =

Yes. Select an item and use Indent in the block toolbar (or press Tab) to nest it under the preceding sibling. Use Outdent (or Shift+Tab) to move it back into the parent list. Indent is unavailable for the first item; Outdent is unavailable for top-level items.

= Does the plugin store data after uninstall? =

No. Checklist content and item states are stored with the WordPress post content. The plugin creates no separate options, tables, or other plugin-owned data.

== Changelog ==

= 0.4.6 =
* Added direct-access guard to block asset manifests.

= 0.4.5 =
* Checkbox marker color set to #B70000

= 0.4.4 =
* Prevent nested checklists from creating placeholder items and normalize legacy direct child items into nested checklists.
* Keep indent/outdent moves and nested-list rendering consistent.

= 0.4.3 =
* Match core list-item indent and outdent behavior, including moving following siblings.

= 0.4.2 =
* Fixed Indent/Outdent state and movement for nested checklist item blocks.

= 0.4.1 =
* Fixed editor registration by removing the unavailable wp-icons script dependency; toolbar icons are now inline.

= 0.4.0 =
* Added core-style toolbar Indent/Outdent controls and Tab/Shift+Tab movement for checklist items; nesting no longer uses an in-item inserter.
* Updated German translations and documentation.

= 0.3.4 =
* Removed the discouraged translation-loader call, set Tested up to 7.2, and shortened the upgrade notices to meet Plugin Check limits.

= 0.3.3 =
* Repair direct child-item markup as a nested list; robustly indent nested lists with explicit grid/list styling.
* Align visual markers with item text and preserve accessible translated status labels, migrations, and the JavaScript-free front end.

= 0.3.2 =
* Fixed front-end nesting of sub-items: nested lists now remain inside the parent list item, occupy their own row beneath the item text, and retain indentation against common theme list resets.

= 0.3.1 =
* Fixed missing item text by rendering comment-stored rich text in PHP with wp_kses_post.
* Added configurable open/done text colors, no strike-through, equal-size markers, and nested checklists.
* Kept accessible translated status labels and a JavaScript-free front end.

= 0.2.0 =
* Fixed checklist marker positioning in the editor and front end using a flex layout with a separate marker column.
* Added a PHP render callback for escaped rich text and translated static status labels; no front-end script is used.
* Updated plugin metadata, accessibility, licensing, documentation, and German translations.

= 0.1.0 =
* Initial release: checklist parent and checklist item blocks.
* Added English and German (de_DE) gettext catalogs.

== Upgrade Notice ==

= 0.4.6 =
Added direct-access guards to block asset manifests.
