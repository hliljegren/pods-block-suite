=== PODS Block Suite ===
Contributors:      hliljegren
Tags:              pods, gutenberg, blocks, custom-fields, dynamic-content
Requires at least: 6.5
Tested up to:      6.7
Requires PHP:      7.4
Stable tag:        1.5.3
License:           GPL-2.0-or-later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

A complete suite of Gutenberg blocks for PODS that lets you display, loop, filter, and conditionally show custom fields directly in the Block Editor without legacy PODS Templates.

== Description ==

**PODS Block Suite** bridges the gap between the PODS Framework and the WordPress Block Editor (Gutenberg). Instead of writing HTML/Magic Tag templates inside PODS, you can visually compose layouts using native WordPress blocks combined with five specialized PODS blocks:

1. **PODS Item Container (`pods-block-suite/item-container`)**
   * Provides a specific Post ID context (or inherits the current post/page context) to all nested inner blocks. Ideal for showcasing a single featured POD item anywhere on a page. You can found a specific POD in the standard WordPress manner by searching by title.
   * The block can also use an URL override where you can set the parameter name. If you the set that parameter in the URL the item container will show that POD instead. E.g. If you have a `product` POD and have set the parameter to be named `product` and then have a product with the slug `my-product` you can add `?product=my-product`to the URL and it will show that POD instead of the selected.

2. **PODS Related Item Container (`pods-block-suite/related-item-container`)**
   * Loops through single or multi-step PODS relationship paths (`pick`) and renders inner blocks for each related item. Supports cascading relationship traversal (e.g. `course → projects`), optional exclusion of the current post when looping back to the starting POD, Flexbox column/row grids, configurable column counts, item limits, and clickable cards.

3. **PODS Item List Container (`pods-block-suite/item-list-container`)**
   Queries and lists items from any selected POD with configurable sorting, pagination, responsive Flexbox grids, and **interactive frontend visitor filters**. Administrators can select which fields visitors can filter by:
   * **Card backgrounds:** Select the featured image or a PODS media field in **Layout & Card Settings**. The first image covers the card; cards without an image remain unchanged.
   * **Selection & Relationship fields (`pick`, `taxonomy`, `boolean`):** Automatically rendered as `<select>` dropdowns populated with available options.
   * **Color fields (`color`):** Filter by named HSL color families, using a dropdown or optional swatches for each enabled color field. Customize labels and matching ranges with the `pods_block_suite_color_list` and `pods_block_suite_color_ranges` filters.
   * **Numeric & Currency fields (`number`, `currency`):** Rendered with a comparison operator selector (`=`, `>`, `>=`, `<`, `<=`) paired with a numeric input.
   * **Text fields & Keyword Search:** Rendered as text inputs for partial matching.

4. **PODS Smart Field (`pods-block-suite/smart-field`)**
   A context-aware field block with dynamic POD and cascading field path selectors (including WordPress standard fields such as `post_thumbnail`, `post_title`, and `post_content`). Traverse one or more PODS relationships directly to display target fields without extra wrapper containers, and automatically adapt output based on field type or manual override:
   * **Media:** Images (with selectable sizes and optional media file links for lightboxes), HTML5 `<video>`, `<audio>`, and file download links.
   * **oEmbed:** Responsive 16:9 embeds for YouTube, Vimeo, and other WordPress oEmbed providers.
   * **Color Picker:** Renders colors as customizable square swatches, circle swatches, or hex labels.
   * **Relationships:** Single or multi-item links/lists displaying any chosen field from the related post.
   * **Layout Controls:** Row (default) or column Flexbox layout and alignment for every field. Multi-value media, relationship, and social fields—as well as multi-step paths traversing one-to-many relationships—can also use list layouts and item limits.
   * **URLs & Text:** Clickable links (with custom label and `target="_blank"` options) or semantic HTML text wrappers (`<div>`, `<p>`, `<h2>`, `<h3>`, `<span>`).

   In the editor, when the current context is not an item of the selected post-type POD, Smart Field previews the first published, non-password-protected item. This is only a preview; frontend output still uses the actual post context.
   Images and videos inherit a `max-height` set on the Smart Field block, including in the editor preview.

5. **PODS Conditional Container (`pods-block-suite/conditional-container`)**
   Visually replaces legacy `[if ...]` / `[else]` template tags in the Block Editor. Conditionally renders nested inner blocks—such as section headings, fallback notices, or related item grids—based on any PODS field or multi-step relationship path (`is not empty`, `is empty`, `equals`, `does not equal`, numeric comparisons, and `contains`), with optional exclusion of the current post on self-referencing paths.

Smart Fields without an explicitly saved layout use the row default, including fields created before version 1.3.0. Links inside PODS blocks do not navigate in the editor; they remain active on the frontend.

== Installation ==

### Standard WordPress Installation
1. Upload the `pods-block-suite` folder to the `/wp-content/plugins/` directory (or clone the repository directly into `/wp-content/plugins/`).
2. Ensure the **PODS Framework** plugin is installed and activated.
3. Activate **PODS Block Suite** through the **Plugins** menu in WordPress.

### Development Setup
If you want to modify the block source files inside `src/`:
1. Navigate to the plugin directory in your terminal: `cd wp-content/plugins/pods-block-suite`
2. Install dependencies: `npm install`
3. Start development watch mode: `npm start`
4. Build production assets: `npm run build`

== Frequently Asked Questions ==

= Do I need to create PODS Templates to use these blocks? =
No. All layout, conditional visibility, and markup are handled directly inside the WordPress Block Editor using inner blocks, **PODS Conditional Container**, and **PODS Smart Field**.

= How does context work when nesting blocks? =
Container blocks (`Item Container`, `Related Item Container`, `Item List Container`, and `Conditional Container`) propagate `postId` and `postType` both in the Block Editor (`providesContext`) and on the frontend (`render_block_context`). You can wrap **PODS Smart Field** or **PODS Related Item Container** blocks inside core `Group`, `Columns`, or `Stack` blocks without losing the item context.

= How can I show a section heading only when related items exist? =
Wrap both the heading and your **PODS Related Item Container** inside a **PODS Conditional Container**, select the same relationship path, and set the condition to **Is not empty (has value)**. To create an `[else]` fallback message, add a second **PODS Conditional Container** set to **Is empty (no value / 0 items)**.

= How should I embed YouTube or Vimeo videos with PODS Smart Field? =
Store the video URL in a standard PODS **Website** or **Plain Text** field, then select that field in **PODS Smart Field** and set **Display As** to **oEmbed (YouTube / Vimeo / Embed)**.

= Is the plugin translation-ready? =
Yes. All interface strings use the `pods-block-suite` text domain and `@wordpress/i18n` / WordPress PHP localization functions.

== Changelog ==
= 1.5.3 =
* Added possibility to do a **URL override** to the **Îtem Container**. This implies that you can easily reuse the **Item container** to show PODS with different id or slug
* Added a field to set the parameter name that is used when iverriding via the URL. 

= 1.5.2 =
* Reworked the **Item Container** so it now uses standard WordPress form for searching for a specific pod. You now select a POD and then can search via the title to find the specific pod.

= 1.5.1 =
* Smart Field previews use a published, unprotected sample item when the editor has no matching post context.
* Fixed Smart Field image and video max-height inheritance, including in editor previews.
* Fixed Smart Field text inheritance of block font size and line height.

= 1.5.0 =
* **PODS Item List Container** now filters and paginates live with the **WordPress Interactivity API**: changing a filter, searching, paging or clearing filters updates the list without a full page reload.
* The URL is kept in sync with `history.pushState`, so filtered views can be bookmarked and shared, and the browser back/forward buttons work.
* As filtering is applied automatically the `Filter` button is hidden when JavaScript is active and remains as a fallback without JavaScript.
* Added removable pills for each active filter, followed by a "Reset filters" link.
* Colors and the monospace font in block styles now use `--pbs-*` CSS custom properties that follow the active theme's color palette and can be overridden by themes.
* Requires WordPress 6.5 or later for the Interactivity API router.

= 1.4.0 =
* Added **PODS Conditional Container** (`pods-block-suite/conditional-container`) for conditionally showing or hiding inner blocks based on field values or multi-step relationship paths (`not_empty`, `empty`, `equals`, `not_equals`, numeric comparisons, and `contains`).
* Added cascading multi-step relationship path selection (`FieldPathSelector`) to **PODS Smart Field**, **PODS Related Item Container**, and **PODS Conditional Container**.
* Added **Exclude current post** option when a relationship path loops back to the starting POD.
* Added editor context propagation (`providesContext`) across container blocks so nested blocks automatically pre-select the active POD in the Block Editor.
* Fixed editor styling and alignment for nested container blocks and color filter sub-controls.

= 1.3.2 =
* Added featured image and PODS media field backgrounds for item list cards.

= 1.3.1 =
* Added optional color swatches for item list color filters.

= 1.3.0 =
* Added customizable color-family filters and metadata-backed color caching.
* Restored Smart Field layout controls for single fields and changed the default layout to row.
* Prevented links within PODS blocks from navigating in the block editor.
* Fixed numeric comparison options, keyword searching, and post visibility in item lists.
* Improved clickable card overlays for nested links.

= 1.2.0 =
* Refactored shared editor logic into reusable modules (`usePodsSchema` hook, `SortControls`, and `LayoutControls` components) under `src/shared/`.
* Consolidated multi-column Flexbox grid and clickable card styles into a shared Dart Sass partial (`src/shared/styles/_flex-layout.scss`).
* Extracted server-side attribute sanitization, PODS field type detection, and contextual inner-block rendering into `includes/render-helpers.php`.
* Enhanced **PODS Smart Field** to detect single vs. repeatable/multi-value fields (`isMultiple`) via the schema REST endpoint, automatically hiding multi-item layout controls for single-value fields such as `post_thumbnail`.

= 1.1.0 =
* Added PODS Framework dependency check with an admin error notice and `Requires Plugins: pods` header.
* Added **Social Icons** display mode to **PODS Smart Field** with automatic platform detection, brand/inherit color styles, icon size, and border-radius controls.
* Added **Max Items** (`limit`) control to **PODS Smart Field** for repeatable fields, media galleries, and relationships.
* Added dynamic **Order By** (supporting PODS numeric/text fields and post-type-supported WordPress fields) and **Sort Direction** (`DESC`, `ASC`, `RAND`) to both **PODS Item List Container** and **PODS Related Item Container**.
* Added Flexbox **Justify Content** alignment and full-width responsive grid handling across container and field blocks.
* Fixed FSE `is-layout-flow` top margin alignment issues on multi-column grids.

= 1.0.0 =
* Initial release of PODS Block Suite.
* Added **PODS Item Container** block with custom Post ID override.
* Added **PODS Related Item Container** block with Flexbox grid layout and clickable cards.
* Added **PODS Item List Container** block with pagination and dynamic frontend visitor filters.
* Added **PODS Smart Field** block supporting Media, oEmbed, Color Swatches, Relationships, Links, and WordPress standard fields.
* Added REST API endpoint (`/wp-json/pods-block-suite/v1/schema`) for live POD and field discovery in the Block Editor.
* Full internationalization (i18n) support under the `pods-block-suite` text domain.
