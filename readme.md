# PODS Block Suite

A complete suite of Gutenberg blocks for the [PODS Framework](https://pods.io/) that lets you display, loop, filter, and conditionally show custom fields directly in the WordPress Block Editor without legacy PODS Templates.

## Included Blocks

### 1. PODS Item Container (`pods-block-suite/item-container`)
* Provides a specific Post ID context (or inherits the current post/page context) to all nested inner blocks. Ideal for showcasing a single featured POD item anywhere on a page. You can found a specific POD in the standard WordPress manner by searching by title.
* The block can also use an URL override where you can set the parameter name. If you the set that parameter in the URL the item container will show that POD instead. E.g. If you have a `product` POD and have set the parameter to be named `product` and then have a product with the slug `my-product` you can add `?product=my-product`to the URL and it will show that POD instead of the selected.

### 2. PODS Related Item Container (`pods-block-suite/related-item-container`)
Loops through single or multi-step PODS relationship paths (`pick`) and renders inner blocks for each related item.
* **Multi-Step Relationship Traversal:** Traverse chained relationships directly in the inspector (e.g. `course → projects`) without nesting multiple container blocks.
* **Exclude Current Post:** When a relationship path loops back to the starting POD, optionally exclude the current post from the results (e.g. *"Other projects in this course"*).
* **Flexbox Grid Layout:** Supports column/row layouts with configurable column counts (`1–6`) and `justify-content` alignment (`center`, `flex-start`, `flex-end`, `space-between`, `space-around`, `space-evenly`).
* **Custom Sorting & Limits:** Sort related items by supported WordPress standard fields or target PODS fields (with automatic numeric sorting for `number` and `currency` fields), set `ASC`/`DESC`/`Random` order, and optionally cap the maximum number of displayed items.
* **Clickable Cards:** Optional card wrapper (`Link to post`) that links each item to its single post permalink.

### 3. PODS Item List Container (`pods-block-suite/item-list-container`)
Queries and lists items from any selected POD with configurable sorting, pagination, responsive Flexbox grids, and **interactive frontend visitor filters**.
* **Flexbox Grid & Alignment:** Supports column/row layouts (`1–6` columns), `justify-content` alignment controls, and clickable card wrappers.
* **Card Background Images:** Choose the featured image or a PODS media field under **Layout & Card Settings**. The first image is displayed centered and covering each card; cards without an image remain unchanged.
* **Custom Sorting:** Order items by supported WordPress standard fields, PODS custom fields (automatically cast numerically for `number` and `currency` fields), or `Random` order.
* **Selection & Relationship fields (`pick`, `taxonomy`, `boolean`):** Automatically rendered as `<select>` dropdowns populated with available options.
* **Color fields (`color`):** Filter by named HSL color families, using a dropdown or the optional **Use Color Swatches** setting for each enabled color field. Colors below 15% lightness are black, colors at 90% lightness or higher are white, and colors in between with saturation below 10% are gray. Other colors match hue-based families; some light pinks also match red.
* **Numeric & Currency fields (`number`, `currency`):** Rendered with a comparison operator selector (`=`, `>`, `>=`, `<`, `<=`) paired with a numeric input.
* **Text fields & Keyword Search:** Rendered as text inputs for partial matching.
* **Live filtering & pagination:** Built on the WordPress Interactivity API. Filters, search and pagination update the list in place, and the URL is synced with `history.pushState` so filtered views can be bookmarked or shared. Active filters are shown as removable pills with a "Reset filters" link. Without JavaScript the form falls back to a regular page load using the Filter button.

### 4. PODS Smart Field (`pods-block-suite/smart-field`)
A context-aware field block with dynamic POD and cascading field path selectors (including WordPress standard fields supported by the selected POD). Traverse one or more relationships directly (e.g. `author → post_title` or `course → projects → post_title`) and automatically adapt output based on field type or manual **Display As** override:
* **Media:** Images (with selectable sizes and optional media file links for lightboxes), HTML5 `<video>`, `<audio>`, and file download links.
* **Social Icons:** Automatically detects platforms (Instagram, LinkedIn, GitHub, X/Twitter, Facebook, YouTube, TikTok, Bluesky, Mastodon, Pinterest, Vimeo, Email, and Website) from single or repeatable URL fields, with Brand Colors or inherited text color, size, and corner radius (`0%–50%`) controls.
* **oEmbed:** Responsive 16:9 embeds for YouTube, Vimeo, and other WordPress oEmbed providers.
* **Color Picker:** Renders colors as customizable square swatches, circle swatches, or hex labels.
* **Relationships:** Single or multi-item links/lists displaying any chosen field from the related post.
* **Layout Controls:** Row (default) or column Flexbox layout and `justify-content` alignment for every field. Media, relationship, and social fields—as well as multi-step paths traversing one-to-many relationships—also support list layouts and item limits.
* **URLs & Text:** Clickable links (with custom label and `target="_blank"` options) or semantic HTML text wrappers (`<div>`, `<p>`, `<h2>`, `<h3>`, `<span>`).

In the editor, when the current context is not an item of the selected post-type POD, Smart Field previews the first published, non-password-protected item. This is only a preview; frontend output still uses the actual post context.
Images and videos inherit a `max-height` set on the Smart Field block, including in the editor preview.

### 5. PODS Conditional Container (`pods-block-suite/conditional-container`)
Visually replaces legacy `[if ...]` / `[else]` template tags in the Block Editor by conditionally rendering inner blocks based on a PODS field or multi-step relationship path.
* **Supported Operators:** `Is not empty (has value)`, `Is empty (no value / 0 items)`, `Equals (=)`, `Does not equal (!=)`, `Greater than (>)`, `Greater than or equal (>=)`, `Less than (<)`, `Less than or equal (<=)`, and `Contains text`.
* **Relationship-Aware Conditions:** Evaluates whether related items exist along a multi-step path (including optional **Exclude current post** filtering), making it easy to hide section headings when a related list is empty or display fallback blocks when no items match.

Links inside Pods Block Suite blocks do not navigate in the block editor; they remain active on the front end.

Smart Fields without an explicitly saved layout use the row default, including fields created before this default changed. Their alignment is independent of the surrounding container.

Post-backed blocks only render posts the current visitor can access. Private and unpublished posts require the appropriate WordPress capabilities, and password-protected posts require the visitor to enter their password first. Item lists exclude password-protected posts entirely, including from filters and pagination.

### Custom color families

Use both `pods_block_suite_color_list` (IDs and labels) and `pods_block_suite_color_ranges` (matching rules) to add a family:

```php
add_filter( 'pods_block_suite_color_list', function ( $colors ) {$colors['brown'] = __( 'Brown', 'my-text-domain' );
	return $colors;
} );
add_filter( 'pods_block_suite_color_ranges', function ( $ranges ) {$ranges['brown'] = array(
		array(
			'hue'        => array( 15, 45 ),
			'saturation' => array( 30, 100 ),
			'lightness'  => array( 15, 50 ),
		),
	);
	return $ranges;
} );
```

Each family may have multiple alternative ranges; omitted components are unrestricted. Hue is in degrees (0–360), saturation and lightness in percent (0–100). Bounds include the start and exclude the end, except that an end of 100 includes 100% for saturation and lightness. Hue bounds can wrap around zero, e.g. [345, 15]. Families can overlap. Invalid or missing rules produce an error when selected.
Swatches show a representative color from the first range, not an exact stored color. Families with invalid or missing ranges are shown as text.
Distinct metadata-backed colors and their HSL values are cached for up to one hour and invalidated by WordPress metadata changes. Table-backed and user-meta colors are read on each filtered request. Large numbers of distinct colors can still make queries expensive.

## Theme Colors & Styling

The **Item List Container** and **Smart Field** blocks style themselves with CSS custom properties, defined by `src/shared/styles/_theme-tokens.scss`. By default they try to pick up your theme's `theme.json` palette (`base`/`background`, `contrast`/`foreground`, `accent-1`/`primary`) and fall back to neutral defaults.

| Variable | Purpose |
| --- | --- |
| `--pbs-bg` / `--pbs-fg` | Background and text color |
| `--pbs-accent`, `--pbs-accent-hover`, `--pbs-accent-fg` | Buttons and highlights, and the text color on them |
| `--pbs-border`, `--pbs-border-strong` | Borders, derived from `currentColor` |
| `--pbs-surface-subtle`, `--pbs-surface-hover` | Pills and hover backgrounds, derived from `currentColor` |
| `--pbs-monospace` | Monospace font stack |

The variables are set on the block wrapper, so override them with a selector targeting the block (a rule on `:root` is overridden by the block's own definition):

```css
.wp-block-pods-block-suite-item-list-container,
.wp-block-pods-block-suite-smart-field {
	--pbs-accent: #b3261e;
	--pbs-accent-fg: #fff;
	--pbs-monospace: "JetBrains Mono", monospace;
}
```

Alternatively, define the palette slugs above in your `theme.json` and the blocks follow automatically.

## Architecture & Shared Modules
To keep the codebase DRY and maintainable across all blocks, shared logic is organized under `src/shared/` and `includes/`:

- `src/shared/hooks/usePodsSchema.js`: Fetches and caches the `/pods-block-suite/v1/schema` endpoint, auto-selects context PODs, and formats dropdown options.
- `src/shared/components/FieldPathSelector.js`: Cascading field and relationship path selector shared across **Smart Field**, **Related Item Container**, and **Conditional Container**.
- `src/shared/components/SortControls.js`: Shared `Sort Direction` (`DESC`, `ASC`, `RAND`) and grouped `Order By` selector.
- `src/shared/components/LayoutControls.js`: Shared Flexbox layout (`row`/`column`, `justify-content`, `columns`) and clickable card (`linkToPost`) inspector controls.
- `src/shared/styles/_flex-layout.scss`: Shared Dart Sass mixin (`@include pods-flex-container(...)`) for responsive multi-column Flexbox grids and FSE margin normalization.
- `includes/render-helpers.php`: Server-side helpers for layout attribute sanitization, PODS field type resolution, multi-step relationship resolution (`pods_block_suite_resolve_relation_path()`), and `WP_Block` contextual rendering (`pods_block_suite_render_contextual_inner_blocks()`).

## Installation
### Standard WordPress Installation
1. Download the latest `pods-block-suite.zip` from **Releases** (or clone this repository into `/wp-content/plugins/`).
2. Ensure the **PODS Framework** plugin is installed and activated.
3. Activate **PODS Block Suite** through the Plugins menu in WordPress.

## Development Setup
If you want to modify the block source files inside `src/`:

```bash
cd wp-content/plugins/pods-block-suite
npm install
npm start          # Development watch mode
npm run build      # Build production assets
npm run plugin-zip # Create a clean WordPress plugin zip
```

## Changelog
### 1.5.3
* Added possibility to do a **URL override** to the **Îtem Container**. This implies that you can easily reuse the **Item container** to show PODS with different id or slug
* Added a field to set the parameter name that is used when iverriding via the URL. 

### 1.5.2
* Reworked the **Item Container** so it now uses standard WordPress form for searching for a specific pod. You now select a POD and then can search via the title to find the specific pod.

### 1.5.1
* Smart Field previews use a published, unprotected sample item when the editor has no matching post context.
* Fixed Smart Field image and video max-height inheritance, including in editor previews.
* Fixed Smart Field text inheritance of block font size and line height.

### 1.5.0
* **PODS Item List Container** now filters and paginates live with the **WordPress Interactivity API**: changing a filter, searching, paging or clearing filters updates the list without a full page reload.
* The URL is kept in sync with `history.pushState`, so filtered views can be bookmarked and shared, and the browser back/forward buttons work.
* As filtering is applied automatically the `Filter` button is hidden when JavaScript is active and remains as a fallback without JavaScript.
* Added removable pills for each active filter, followed by a "Reset filters" link.
* Colors and the monospace font in block styles now use `--pbs-*` CSS custom properties that follow the active theme's color palette and can be overridden by themes.
* As we now use the **WordPress Interactivity API** WordPress 6.5 or later is now a requirement.

### 1.4.0
* Added **PODS Conditional Container** (```pods-block-suite/conditional-container```) for conditionally showing or hiding inner blocks based on field values or multi-step relationship paths (```not_empty```, ```empty```, ```equals```, ```not_equals```, numeric comparisons, and ```contains```).
* Added cascading multi-step relationship path selection (```FieldPathSelector```) to **PODS Smart Field***, **PODS Related Item Container**, and **PODS Conditional Container**.
* Added **Exclude current post** option when a relationship path loops back to the starting POD.
* Added editor context propagation (```providesContext```) across container blocks so nested blocks automatically pre-select the active POD in the Block Editor.
* Fixed editor styling and alignment for nested container blocks and color filter sub-controls.

### 1.3.2
* Added featured image and PODS media field backgrounds for item list cards.

### 1.3.1
* Added optional color swatches for item list color filters.

### 1.3.0
* Added customizable color-family filters and metadata-backed color caching.
* Restored Smart Field layout controls for single fields and changed the default layout to row.
* Prevented links within PODS blocks from navigating in the block editor.
* Fixed numeric comparison options, keyword searching, and post visibility in item lists.
* Improved clickable card overlays for nested links.

### 1.2.0
* Refactored shared editor logic into reusable modules (`usePodsSchema` hook, `SortControls`, and `LayoutControls` components) under `src/shared/`.
* Consolidated multi-column Flexbox grid and clickable card styles into a shared Dart Sass partial (`src/shared/styles/_flex-layout.scss`).
* Extracted server-side attribute sanitization, PODS field type detection, and contextual inner-block rendering into `includes/render-helpers.php`.
* Enhanced **PODS Smart Field** to detect single vs. repeatable/multi-value fields (`isMultiple`) via the schema REST endpoint, automatically hiding multi-item layout controls for single-value fields such as `post_thumbnail`.

### 1.1.0
* Added PODS Framework dependency check with an admin error notice and `Requires Plugins: pods` header.
* Added **Social Icons** display mode to **PODS Smart Field** with automatic platform detection, brand/inherit color styles, icon size, and border-radius controls.
* Added **Max Items** (`limit`) control to **PODS Smart Field** for repeatable fields, media galleries, and relationships.
* Added dynamic **Order By** (supporting PODS numeric/text fields and post-type-supported WordPress fields) and **Sort Direction** (`DESC`, `ASC`, `RAND`) to both **PODS Item List Container** and **PODS Related Item Container**.
* Added Flexbox **Justify Content** alignment and full-width responsive grid handling across container and field blocks.
* Fixed FSE `is-layout-flow` top margin alignment issues on multi-column grids.

### 1.0.0
* Initial release of **PODS Block Suite**.
* Added **PODS Item Container** block with custom Post ID override.
* Added **PODS Related Item Container** block with Flexbox grid layout and clickable cards.
* Added **PODS Item List Container** block with pagination and dynamic frontend visitor filters.
* Added **PODS Smart Field** block supporting Media, oEmbed, Color Swatches, Relationships, Links, and WordPress standard fields.
* Added REST API endpoint (`/wp-json/pods-block-suite/v1/schema`) for live POD and field discovery in the Block Editor.
* Full internationalization (i18n) support under the `pods-block-suite` text domain.