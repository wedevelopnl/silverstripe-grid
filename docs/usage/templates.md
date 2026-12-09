# Template Integration

This guide covers the frontend render contract: where to put templates, how the holder chain composes, what classes get emitted, and how a theme overrides the module defaults.

## Page template

Page types with `GridPageExtension` expose `$UseGrid`, `$GridZone(<zone>)` and `$Sections`. The canonical pattern is:

```silverstripe
<% if $UseGrid %>
    $GridZone('main')
<% else %>
    $Content
<% end_if %>
```

The frontend template renders the raw stored `$UseGrid` field unconditionally — there is no separate render-time gate. The stored value is seeded from `use_grid_by_default` when a page is created (see [Default editor on new pages](#default-editor-on-new-pages)), so with the default (`true`) the `<% else %>` branch never fires and you can simplify to `$GridZone('main')`. The per-page editor toggle (see [below](#per-page-editor-toggle)) only governs which editor the CMS shows; it does not change how the template reads `$UseGrid`.

### `$GridZone` vs `$Sections`

`$GridZone(<zone>)` returns **every** root element of a zone in Sort order and renders them in place — there is nothing to loop. `$Sections` is a Section-only relation, so it never includes [shared blocks](shared-blocks.md) — a page that places one renders it only through `$GridZone`.

| | `$GridZone('main')` | `$Sections` |
|---|---|---|
| Sections | yes | yes |
| Shared block placements | yes | **no** |
| Zone filtering | built in | `.Filter('Zone', …)` |

`$Sections` remains supported for backwards compatibility. Use `$GridZone` in new templates, and switch existing ones before placing a shared block on a page they render.

### Looping a zone

`$GridZone` is still a list. Loop it when each root element needs markup of its own, such as a wrapper or a `$Pos`-based class:

```silverstripe
<% loop $GridZone('main') %>
    <div class="zone-item zone-item-$Pos">$Me</div>
<% end_loop %>
```

`$Me` renders the element through its holder chain, exactly as the bare `$GridZone('main')` does. Templates written as `<% loop $GridZone('main') %>$Me<% end_loop %>` keep working, but the loop adds nothing there.

## Multi-zone pages

A page gets multiple zones by declaring one `GridEditorField` per zone, each with a different zone string:

```php
$fields->addFieldToTab('Root.Main', GridEditorField::create('GridEditorMain', (int) $this->ID, 'main'));
$fields->addFieldToTab('Root.Main', GridEditorField::create('GridEditorSidebar', (int) $this->ID, 'sidebar'));
```

`$GridZone` takes the zone name, so each region renders its own call. It is falsy for an empty zone, so a region can be left out when it has no content:

```silverstripe
<div class="main">
    $GridZone('main')
</div>
<% if $GridZone('sidebar') %>
    <aside>$GridZone('sidebar')</aside>
<% end_if %>
```

The older `$Sections.Filter('Zone', 'main')` form still works, but it omits shared block placements.

Sort values are independent per zone, so reordering one zone never renumbers another. `.docker/app/src/MultiZonePage.php` in this repository is a working two-zone page type used by the E2E suite.

## Per-page editor toggle

To let CMS users switch between the grid editor and the Content `HTMLEditorField` on a per-page basis, opt in on the page type:

```yaml
App\Pages\ArticlePage:
  enable_editor_toggle: true
```

With the toggle enabled a **"Use grid on this page"** checkbox appears in the CMS form and the editor shown reflects the stored `UseGrid` value, which CMS users can flip per page. With the toggle disabled the checkbox is hidden and the CMS always shows the grid editor — but the stored `UseGrid` value (seeded from `use_grid_by_default`) is unchanged, and the template still renders it. The toggle only affects the CMS editor-selection logic, never how the frontend reads `$UseGrid`.

## Default editor on new pages

The grid is enabled by default on newly created pages. Override per page type in YAML:

```yaml
App\Pages\ArticlePage:
  use_grid_by_default: true    # default — grid editor on new pages

App\Pages\JobPage:
  use_grid_by_default: false   # content editor on new pages (template renders $Content)
```

`use_grid_by_default` seeds the stored `UseGrid` field on every newly created page, regardless of the toggle. Because the frontend template renders the raw `$UseGrid` field, setting `use_grid_by_default: false` **without** the toggle stores `false` on new pages, so the template's `<% else %>` branch fires and `$Content` renders instead of the grid. Combine it with `enable_editor_toggle: true` when you also want CMS users to flip the value per page.

## The holder chain

Each element renders in two passes:

1. **Holder** — outer wrapper: `{ClassName}_holder.ss`. Falls back to `GridElement_holder.ss` (the module ships one that just emits `$Element`).
2. **Inner** — content: `{ClassName}.ss`.

`GridElement::forTemplate()` renders `{ClassName}_holder.ss`, which references `$Element`, which in turn renders `{ClassName}.ss`. The split lets the holder contribute framework classes (e.g. a Bootstrap `row`) while the inner template renders content.

The module ships holders for `Section`, `Row`, and `Column`. Content elements typically reuse the default `GridElement_holder.ss` (it just emits `$Element`) and render everything inside `{ClassName}.ss`.

### What the default holders produce

The shipped templates (simplified — the actual files carry conditional class attributes):

```silverstripe
<!-- Section_holder.ss -->
<section class="$HolderClasses.ATT" data-element="$SimpleClassName.LowerCase" id="$Anchor">
    <div class="$ContainerClasses">$Element</div>
</section>

<!-- Row_holder.ss -->
<div class="$HolderClasses.ATT" data-element="$SimpleClassName.LowerCase" id="$Anchor">$Element</div>

<!-- Column_holder.ss -->
<div class="$HolderClasses.ATT" data-element="$SimpleClassName.LowerCase" id="$Anchor">$Element</div>
```

Every holder carries a `data-element` attribute derived from `SimpleClassName.LowerCase` — the lowercased short class name. For the shipped containers that's `section`, `row`, and `column`; a subclass like `App\Grid\Sections\HeroSection` would render `data-element="herosection"`. The attribute is stable for E2E selectors and frontend scripts to target, regardless of `ExtraClass` or theme class overrides.

### Class contribution

`getHolderClasses()` on `GridElement` concatenates:

1. `Style` (DB field, user-picked)
2. `ExtraClass` (DB field, power-user CSS hook)
3. Anything returned by `provideHolderClasses()` (subclass override)
4. Anything appended via the `updateHolderClasses` extension hook

`Row` and `Column` override `provideHolderClasses()` to add the `GridAdapterInterface`-generated width/offset/visibility classes. Content elements don't override it — their styling typically lives inside the inner template.

## Overriding module templates

SilverStripe resolves templates by namespace. The module's templates live under `templates/WeDevelop/Grid/Model/` and `templates/WeDevelop/Grid/Includes/`. A theme that wants to change rendering copies the file into the theme's matching namespace:

```
themes/my-theme/templates/WeDevelop/Grid/Model/Section_holder.ss
themes/my-theme/templates/WeDevelop/Grid/Model/Column.ss
themes/my-theme/templates/WeDevelop/Grid/Model/MediaElement.ss
themes/my-theme/templates/WeDevelop/Grid/Includes/MediaBlock.ss
```

Once `my-theme` is registered in the theme cascade, its copies win over the module's defaults.

Don't edit the module's files directly — your overrides will disappear on the next composer update. Always copy into the theme.

## Customising container output

Each container exposes a distinct extension hook for the classes on its grid wrapper, fired just before rendering:

| Element | Method | Hook |
|---------|--------|------|
| `Section` | `getContainerClasses()` | `updateContainerClasses` |
| `Row` | `getRowClasses()` | `updateRowClasses` |
| `Column` | `getColumnClasses()` | `updateColumnClasses` |

In addition, **every** element fires `updateHolderClasses` from `GridElement::getHolderClasses()` — use that hook to touch the outer holder element's classes (see [Class contribution](#class-contribution)) on any element, container or content.

Register an extension on the element class to inject framework-specific classes without forking the template:

```php
// app/_config/grid.yml
WeDevelop\Grid\Model\Section:
  extensions:
    - App\Extensions\SectionThemeExtension
```

```php
namespace App\Extensions;

use SilverStripe\Core\Extension;

class SectionThemeExtension extends Extension
{
    public function updateContainerClasses(string &$classes): void
    {
        $classes .= ' my-theme__section';
    }
}
```

## The `$Me` loop pattern

The container templates loop their children with `$Me`, which lets each element pick its own template chain. `$GridZone` does the same for a zone's root elements without a loop:

```silverstripe
$GridZone('main')                      {# each root → Section_holder.ss → Section.ss  #}
<% loop $Rows %>$Me<% end_loop %>      {# → Row_holder.ss → Row.ss                    #}
<% loop $Columns %>$Me<% end_loop %>   {# → Column_holder.ss → Column.ss              #}
<% loop $Elements %>$Me<% end_loop %>  {# → {ClassName}_holder.ss → {ClassName}.ss    #}
```

`Section.ss` loops `$Rows`, `Row.ss` loops `$Columns`, `Column.ss` loops `$Elements`. The loops are `has_many` relations defined on the container models — if you need to filter (e.g. hide unpublished children on live), do it in a getter on the model, not in the template.

## Responsive images (MediaExtension)

An element carrying `MediaExtension` — the shipped `MediaElement`, or any element you apply it (or `BlockMediaExtension`) to — renders its media through the `MediaBlock` include:

```silverstripe
<% include WeDevelop/Grid/Includes/MediaBlock %>
```

The include handles image/video discrimination, aspect-ratio wrapping, captions, and responsive image sizing via the grid adapter's `getContainerMaxWidth()` + `getColumnPixelWidth()` methods. Override the include's template in your theme to customise wrapping markup; neither extension needs to change.

What the include renders:

- **Image sizes.** Up to three versions of the image, at half, once and twice its layout width, offered through `srcset` with width descriptors. No version is wider than the upload (`ScaleMaxWidth` on Auto, `FillMax` for a fixed ratio), and versions of the same width collapse to one; with only one left, there is no `srcset` or `sizes`. The `width` and `height` attributes are those of the file in `src`.
- **Focus point.** With [`jonom/focuspoint`](https://packagist.org/packages/jonom/focuspoint) installed, an image with a fixed ratio is cropped with `FocusFillMax`, so the focus point an editor sets stays in view. Without it, the crop is centred. An image on Auto is never cropped.
- **Alt text and caption.** With a caption, the image's `alt` is empty and the caption is the `figcaption`, so a screen reader reads it once. Without one, the `alt` is the image file's title.
- **Video.** The player sits in a `figure` with the caption as `figcaption`. Its `title` is the video's name, else the block title. On Auto it is boxed in the adapter's 16:9 class; the Tailwind preset's ratio classes carry `*:w-full *:h-full` so the player fills the box.

The values the include reads, for a theme copy of it:

| Value | Holds |
|---|---|
| `$MediaImageSourceURL` | URL of the version at the layout width (the 1× version); `null` without an image or a generated version |
| `$MediaImageSrcset` | the `srcset` value, narrowest first; empty with one version |
| `$MediaImageSizes` | the `sizes` value: `(min-width: <bp>px) <layout width>px, 100vw`, where `<bp>` is the smallest viewport at which the container reaches its maximum width |
| `$MediaImageRealWidth`, `$MediaImageRealHeight` | the width and height of the file in `src` |
| `$MediaImageAlt` | the `alt` value: empty beside a caption, the image title without one |
| `$MediaImageWidth`, `$MediaImageHeight` | the layout size the versions are computed from |
| `$MediaRatioClass` | the chosen ratio's class; `null` on Auto (an image on Auto keeps its own shape) |
| `$MediaVideoRatioClass` | the chosen ratio's class, or the 16:9 class on Auto |

`ContentElement.ss` places the media by its **Media position** at every content column width. At full width, "Before content" (and an unset value) renders the media above the text, "After content" renders the text first, and "After content on desktop" stacks both in the layout row, full width each, with the adapter's order classes: media first on small screens, below the text from the default viewport up.

## Admin toolbar menu

With [`wedevelopnl/silverstripe-admintoolbar`](https://packagist.org/packages/wedevelopnl/silverstripe-admintoolbar) installed, the front-end toolbar gains a **Grid** menu. It maps the current page's grid zone by zone — sections, rows, columns, content elements and shared-block placements — with a link to each item's editor. A placement is one item and links to its block in the shared-block library.

![The toolbar's Grid menu open on a page with three sections: "Hero" with one full-width column, "What we do" with an 8-of-12 intro column offset by two tracks above three equal card columns, and "Get in touch" split 7 and 5 — each row named above its faint 12-track ruler, each column headed with its span, and each section, row, column and content element a link to its editor](../images/admin-toolbar-grid-menu.png)

- Columns are laid out as at the **default viewport**: on their row's tracks, at their width and offset, with the span (`8/12`) in the column's header. Per-viewport overrides are not shown. A column hidden at the default viewport is drawn dashed and faded and marked `hidden`.

- Nothing to configure: the toolbar discovers the menu on its own. Render `$AdminToolbar` in your page template as the toolbar's README describes. Without the toolbar the module needs nothing and the menu simply does not exist.
- The menu shows only to members the toolbar shows itself to, and only on pages that use the grid by the same rule the CMS editor applies: always, unless the page type enables the [editor toggle](#per-page-editor-toggle) and `UseGrid` is off. It is left out when the member can view no element on the page.
- Elements the member cannot view are left out; links appear only where the member can edit. With more than one zone, each gets a heading, `main` first.
- The menu's styles ship as `client/dist/styles/admin-toolbar-menu.css` and build on the toolbar's own `--ssat-*` custom properties, so it follows the toolbar's look.
- To switch it off:

  ```yaml
  WeDevelop\Grid\AdminToolbar\GridMenu:
    enabled: false
  ```

## Frontend asset pipeline

The module ships a compiled bundle at `client/dist/` (exposed via composer's `extra.expose`). CMS pages serve it automatically. Project-level CSS is outside the module's scope — import the shipped CSS variables and ship your own styles.

The grid requires the `SS_GRID_ADAPTER` env var to be set (a preset name — `bootstrap` or `tailwind` — or a custom adapter FQCN); it selects which CSS framework's width/offset/visibility classes the Row and Column holders emit. An unset or invalid value throws at container boot. See [Grid Adapter System](../architecture/grid-adapter.md).

## See also

- [The grid editor](grid-editor.md) — what CMS users build with the structure these templates render
- [Custom content elements](custom-elements.md) — adding new block types
- [Backend Architecture](../architecture/backend.md#cms-integration) — how `GridPageExtension` wires `$UseGrid` and `$Sections`
- [Grid Adapter System](../architecture/grid-adapter.md) — how width/offset classes get generated for Section/Row/Column holders
