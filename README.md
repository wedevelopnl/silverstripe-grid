# SilverStripe Grid

A grid-based content block system for SilverStripe 6. Editors compose pages from **Section → Row → Column → content block** instead of one long HTML field, and the column widths they pick are emitted as your CSS framework's own classes — Bootstrap, Tailwind, or an adapter you write yourself.

![The grid editor on the Content tab of the SilverStripe page edit form, replacing the usual single HTML content field](docs/images/cms-context.png)

## Why

Elemental-style modules give editors a flat list of blocks and leave layout to the developer. Page builders give editors full layout control and leave the design system behind. This module sits between the two: the hierarchy is fixed and validated on the server, but within it editors control widths, offsets, and per-breakpoint visibility — and every choice resolves to classes your theme already ships.

- **A hierarchy that cannot be broken.** Sections hold rows, rows hold columns, columns hold content. Enforced at write time and at drop time, not just in the UI.
- **Framework-agnostic output.** One config-driven adapter turns a column of width 8 into `col-md-8` (Bootstrap), `md:col-span-8` (Tailwind), or whatever your own framework spells it — each at that framework's own breakpoint, since the viewport names come from the adapter too.
- **Responsive per column.** One default layout per column, plus overrides only for the breakpoints that differ.
- **Versioned like the rest of the CMS.** Draft/live, publish-with-the-page, per-element history, and a read-only grid in the history viewer.
- **Drag and drop across containers.** Move a block into another column, a column into another row, a row into another section — with optimistic updates and rollback on failure.
- **Shared blocks.** Maintain a piece of content once in a central library and place it on any number of pages. Edit it anywhere, publish it on its own schedule, detach it when one page needs to diverge. ([guide](docs/usage/shared-blocks.md))
- **Multi-locale ready.** Optional [Fluent](docs/fluent.md) integration gives each locale its own isolated grid.

## The content model

```
Page
└── Section          zone-scoped band; with section-rooted shared blocks, the only thing allowed at page level
    └── Row          horizontal group
        └── Column   carries width / offset / visibility per viewport
            └── Content block   HTML or media (shipped), or your own
```

Writing a Section automatically creates the Row and Column beneath it, so a new section is usable immediately. Everything at page level — Sections and shared-block placements — carries a **zone** (`main`, `sidebar`, …), which is how one page can host several independent grids.

That same tree in the editor — a section holding a centred 8-of-12 intro row above a row of three 4-column cards:

![A section containing two rows: a centred 8-of-12 intro column, then a row of three 4-column cards, each column showing its width and offset picker](docs/images/editor-overview.png)

## Responsive layout, per column

Each column stores one default layout plus overrides for the breakpoints that differ. Editors pick which viewport they are editing from the adapter's own breakpoints, and the picker reports which ones carry overrides and offers to reset them:

![The viewport picker listing six Bootstrap viewports, marking the default, and offering to reset overrides per viewport or across all of them](docs/images/viewport-picker.png)

Nothing is written for a viewport that matches the default, so a column that never changes stores no overrides at all.

The [grid editor guide](docs/usage/grid-editor.md) walks through the rest of the editing experience.

## Requirements

- PHP ^8.3
- `silverstripe/framework` ^6.0, `silverstripe/cms` ^6.0, `silverstripe/admin` ^3.0, `silverstripe/versioned` ^3.0, `silverstripe/vendor-plugin` ^3.0
- `unclecheese/display-logic` ^4.0, `wedevelopnl/silverstripe-media-field` ^6.0
- Node >= 26 — only if you build the frontend bundle yourself; the package ships a compiled one

Optional:

- `silverstripe/reports` — adds the Grid Elements and Shared Blocks reports to CMS Reports
- `tractorcow/silverstripe-fluent` — multi-locale support, one isolated grid per locale ([guide](docs/fluent.md))
- `wedevelopnl/silverstripe-admintoolbar` — adds a Grid menu to the front-end admin toolbar, mapping the page's grid with edit links ([guide](docs/usage/templates.md#admin-toolbar-menu))
- `silverstripe/userforms` (^7.1) — adds a Form grid element: a CMS-built form whose fields, recipients and submissions belong to the block ([guide](docs/usage/userforms.md))
- `silverstripe-terraformers/keys-for-cache` (^3.0) — gives every grid element a cache key that follows its content, for `<% cached %>` blocks ([guide](docs/usage/keys-for-cache.md))
- `jonom/focuspoint` (^6.0) — crops a block image with a fixed aspect ratio around the focus point an editor sets ([guide](docs/usage/templates.md#responsive-images-mediaextension))

> **Conflict:** this module conflicts with `dnadesign/silverstripe-elemental` and replaces its functionality. Coming from Elemental? See the [migration guide](docs/migration.md).

## Getting started

**1. Install.**

```bash
composer require wedevelopnl/silverstripe-grid
```

**2. Choose a CSS framework adapter.** `SS_GRID_ADAPTER` is required and has no default — an unset, empty, or invalid value throws when the container boots, which will also abort `dev/build`. Set it to a bundled preset (`bootstrap` or `tailwind`, case-insensitive) or to the FQCN of your own adapter:

```dotenv
SS_GRID_ADAPTER="bootstrap"
```

**3. Enable the editor on your page types.**

```yaml
# app/_config/grid.yml
Page:
  extensions:
    Grid: WeDevelop\Grid\Extensions\GridPageExtension
```

**4. Render the grid in the page template.**

```silverstripe
$GridZone('main')
```

**5. Build the database.**

```bash
vendor/bin/sake db:build --flush
```

That is a complete integration. Open a page in the CMS and the grid editor is on its Content tab.

From here, the two things most projects do next are [adding their own content blocks](docs/usage/custom-elements.md) and [overriding the module's templates in their theme](docs/usage/templates.md).

## Documentation

The full map, with a line on what each document covers, is in [`docs/`](docs/README.md).

**Start here**

- [The grid editor](docs/usage/grid-editor.md) — what the CMS editing experience looks like and what every control does

**Building with it**

- [Shared blocks](docs/usage/shared-blocks.md) — content maintained once and placed on many pages
- [Custom content elements](docs/usage/custom-elements.md) — subclass `ContentElement`, add CMS fields and templates
- [Template integration](docs/usage/templates.md) — the holder chain, zones, theme overrides, extension hooks
- [Internationalization](docs/usage/i18n.md) — translating strings, adding a locale, the PHP and JS collectors

**Integrating**

- [Migrating from Elemental / ElementalGrid](docs/migration.md) — the `BuildTask`-based upgrade from SilverStripe 5
- [Fluent (multi-locale)](docs/fluent.md) — setup, copy/clear behaviour, and the locale-aware migration task

**Architecture**

- [Backend architecture](docs/architecture/backend.md) — data model, API layer, services, validation
- [Grid Adapter System](docs/architecture/grid-adapter.md) — writing an adapter for another CSS framework
- [Shared Blocks](docs/architecture/shared-blocks.md) — the block/placement model, its invariants and publishing rules
- [Drag and Drop](docs/architecture/drag-and-drop.md) — the frontend dnd-kit integration and backend reorder pipeline

**Contributing**

- [Contributing guide](CONTRIBUTING.md) — dev environment, tests, coverage, QA, and PR conventions
- [E2E fixture protocol](docs/testing/e2e-fixtures.md) — fixture YAML format, publish states, dev fixture endpoint

## Changelog

See [CHANGELOG.md](CHANGELOG.md) for release history.

## License

BSD-3-Clause. See [LICENSE](LICENSE).

## Maintainers

[WeDevelop](https://www.wedevelop.nl/) — <development@wedevelop.nl>
