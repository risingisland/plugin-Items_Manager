# Items Manager

A GetSimpleCMS-CE plugin for managing product or service listings, organised into groups with flexible card layouts, image carousels, and lightbox support.

## Requirements

- GetSimpleCMS-CE
- PHP with SQLite3 extension enabled

## Installation

1. Copy `gs_items.php` and the `gs_items/` folder into your GetSimple `plugins/` directory.
2. Activate the plugin from the GetSimple admin Plugins screen.
3. A **GS Items** entry will appear in the Pages sidebar menu.

The plugin creates its own SQLite database automatically (`data/other/gs_items.db`) on first load — no manual setup required.

## Concepts

**Groups** are top-level containers (e.g. "Our Services", "Featured Products"). Each group has:
- A name and auto-generated slug
- A description (admin-only, not shown on the front end)
- A card layout: full width, half width (2 columns), or one third (3 columns)
- A default image position (left or right) — only relevant for full-width layout

**Items** belong to a group. Each item has:
- A title and rich-text description (bold, italic, underline, lists)
- One or more images (with drag-to-reorder, sourced from the standard GetSimple `data/uploads/` folder, including subfolders)
- An optional link — to an internal page (picked from a dropdown, supports sub-pages) or an external URL — with a customisable link label
- A "Special" flag, marking the item for inclusion in the cross-group Specials output
- An optional per-item image position override (full-width layout only), which lets items alternate image-left/image-right within the same group

## Admin Interface

- **Groups list** (`?id=gs_items`) — shows all groups with drag-and-drop reordering, item counts, and quick-copy shortcodes. Includes a collapsible shortcode reference.
- **Edit group** (`?id=gs_items&gsi_view=edit_group&group_id=N`) — group settings (collapsible, auto-expanded for new groups) plus the item list with drag-and-drop reordering.
- **Item editor** — opens as a modal. Supports adding images via a file browser (browse existing uploads, including subfolders, or upload new files directly) and a rich-text description editor.

## Front-End Usage

### Display a single group

```
{gs_items group="your-group-slug"}
```
```php
<?php gs_items_group('your-group-slug'); ?>
```

### Display all items marked as Special

```
{gs_items_specials}
{gs_items_specials layout="third"}
{gs_items_specials layout="full" image_side="right" show_group="true"}
```
```php
<?php gs_items_specials('half', 'left', false); ?>
```

Parameters:
| Parameter | Values | Default | Description |
|---|---|---|---|
| `layout` | `full`, `half`, `third` | `half` | Card layout for the specials block |
| `image_side` | `left`, `right` | `left` | Image position for `full` layout (per-item overrides still apply) |
| `show_group` | `true`, `false` | `false` | Show the source group's name above each special item |

### Display all groups at once

```
{gs_all_item_groups}
{gs_all_item_groups display="title"}
{gs_all_item_groups display="title description"}
```
```php
<?php all_item_groups('title description'); ?>
```

The `display` parameter accepts `title`, `description`, or both (space-separated) to show the group's name and/or description as a heading above each group's items. Groups with no items are skipped automatically.

## Front-End Behaviour

- Each item's images render in a Splide.js carousel; clicking an image opens a GLightbox lightbox scoped to that item's images only.
- Cards have hover lift/shadow effects, a coloured top-border accent on Special items, and a styled call-to-action link button.
- Layouts are responsive: half/third-width grids collapse to fewer columns on smaller screens.
- All front-end markup uses `.gsi-` prefixed classes, designed to be easily overridden by your theme's CSS.

## Credits

- [Splide.js](https://splidejs.com/)
- [GLightbox](https://biati-digital.github.io/glightbox/)
- [SortableJS](https://sortablejs.github.io/Sortable/)
- [Tiny Editor](https://github.com/fvilers/tiny-editor)
