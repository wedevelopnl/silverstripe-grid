---
name: e2e-test-reference
description: E2E testing reference for Playwright specs, fixture YAML, test selectors, drag helpers, and fixture publish states. Use when creating new E2E test specs, generating fixture YAML files, or needing reference for test selectors, helpers, drag simulation, or fixture publish states. Also use when asking "how do I write an E2E test", "what test IDs are available", or "how do fixtures work".
---

# E2E Test Reference

Implementation reference for writing Playwright E2E specs in this project. Covers spec structure, fixture system, available helpers, test selectors, and drag simulation.

## Spec Template

Create specs at `tests/E2E/specs/{feature-area}.spec.ts`:

```typescript
import { expect, test } from '@playwright/test';
import { loadFixture, resetFixtures } from '../helpers/fixtures';

test.describe('{Feature Area} — {User Story Summary}', () => {
  test.afterAll(async ({ request }) => {
    await resetFixtures(request);
  });

  test('{describes the full user journey}', async ({ page }) => {
    const fixture = await loadFixture(page.request, '{FixtureName}.yml');
    await page.goto(`/admin/pages/edit/show/${fixture['Page.e2e_page']}`);
    await expect(page.getByTestId('grid-editor-loading')).toBeHidden({ timeout: 15_000 });

    await test.step('{first meaningful user action}', async () => {
      // interactions + assertions
    });

    await test.step('{second meaningful user action}', async () => {
      // interactions + assertions
    });

    await test.step('{verification: final state check}', async () => {
      // assertions proving the journey succeeded
    });
  });
});
```

### Spec conventions

- Use `test.step()` inside a single `test()` block — each step is a phase of the user journey, not an isolated test
- Use `page.request` (not the standalone `request` fixture) for fixture loading — it shares the browser's authenticated session cookies
- Always await `grid-editor-loading` hidden before interacting with the grid
- CMS editor URL: `/admin/pages/edit/show/${fixture['Page.e2e_page']}`
- Frontend URL: the `URLSegment` the fixture states — `'/e2e-feature-test'` (live), `'/e2e-feature-test?stage=Stage'` (draft); the loader returns no URL
- Access element database IDs: `fixture['WeDevelop\\Grid\\Model\\Column.col1']`
- Set viewport for specs with tall hierarchies: `test.use({ viewport: { width: 1280, height: 1400 } })`

## Helpers

### `helpers/fixtures.ts` — Fixture Loading

```typescript
// Load a file of tests/E2E/Fixture/, returns FixtureIds: { 'Page.e2e_page': 42, … }
const fixture = await loadFixture(page.request, 'ElementTree.yml');

// Shorthand: load + open that record's CMS editor + wait for grid
const fixture = await loadAndNavigate(page, 'ElementTree.yml', 'Page.e2e_page');

// Reset all E2E data (what loads inserted, plus every Page, GridElement and SharedBlock, both stages)
await resetFixtures(request);
```

`FixtureIds` is a flat `Record<string, number>` keyed `<Class as written in the fixture>.<identifier>` — use it to reference specific elements by their YAML fixture identifier.

### `helpers/drag.ts` — Drag Simulation

dnd-kit uses PointerSensor with an 8px activation threshold. The helpers simulate raw pointer events and wait on conditions (DragOverlay visible/hidden, preview quiescence) where one exists.

```typescript
// Full drag: activate → move to target → drop
await performDrag(page, sourceLocator, targetLocator);

// Start drag with explicit control over the release
const drag = await startDrag(page, sourceLocator, targetLocator);
// ... intermediate assertions while dragging ...
await drag.release();

// Granular control: activate drag, then position manually
const origin = await activateDragByTitle(page, 'Row A1');
// returns { x, y } center coordinates of the drag handle
// ... enterContainerCenter / manual page.mouse.move ...
// Final move + release + settlement in one call; `label` names the drop in failure messages
await dropAndSettle(page, targetX, targetY, 'A1 before B1');

// Settlement around a drop you release yourself (register BEFORE the release)
const reorder = await startDrag(page, sourceLocator, targetLocator);
const settle = waitForMutationSettlement(page, 'reorder within main');
await reorder.release();
await settle();
```

**Critical timing**: activation waits for the DragOverlay to render; `startDrag` then pauses a bounded 150ms for collision detection to settle at the hover position. The 500ms pause inside the settle function (after the PATCH `/api/reorder` + GET `/api/readTree/` responses) is necessary for TanStack Query cache update and dnd-kit droppable rect re-registration. Full detail: the `dnd-guide` skill's `references/e2e-testing.md`.

## Test Selectors

### Container structure

| Selector | Element |
|----------|---------|
| `getByTestId('grid-editor')` | Main editor wrapper (has `data-zone` attr) |
| `getByTestId('grid-editor-loading')` | Loading spinner |
| `getByTestId('section-block')` | Section container |
| `getByTestId('row-block')` | Row container |
| `getByTestId('column-block')` | Column container |
| `getByTestId('section-header')` | Section header wrapper |
| `getByTestId('row-header')` | Row header wrapper |
| `getByTestId('column-header')` | Column header wrapper |

### Titles and content

| Selector | Element |
|----------|---------|
| `getByTestId('section-title')` | Section title text |
| `getByTestId('row-title')` | Row title text |
| `getByTestId('column-title')` | Column title text |
| `getByTestId('element-card')` | Content element card |
| `getByTestId('element-card-title')` | Content element title |
| `getByTestId('column-badge')` | Column width badge |
| `getByTestId('column-offset-badge')` | Column offset badge |
| `getByTestId('column-badge-listbox')` | Width picker dropdown |
| `getByTestId('column-offset-badge-listbox')` | Offset picker dropdown |

### Controls

| Selector | Element |
|----------|---------|
| `getByTestId('drag-handle')` | Drag handle (has `aria-label="Move {title}"`) |
| `getByTestId('drag-handle-icon')` | Icon within drag handle |
| `getByTestId('collapse-toggle')` | Expand/collapse (has `aria-expanded`) |
| `getByTestId('actions-menu-trigger')` | Three-dot actions menu |
| `getByTestId('add-child-button')` | Add child element |
| `getByTestId('add-child-empty')` | Add child (empty state) |
| `getByTestId('add-child-append')` | Add child (append) |
| `getByTestId('add-content-button')` | Add content element |
| `getByTestId('element-type-picker')` | Element type selection modal |
| `getByTestId('element-type-picker-close')` | Modal close button |
| `getByTestId('element-type-option')` | Clickable element type option |

### Edit links

| Selector | Element |
|----------|---------|
| `getByTestId('section-edit-link')` | Section edit navigation |
| `getByTestId('row-edit-link')` | Row edit navigation |
| `getByTestId('column-edit-link')` | Column edit navigation |

### Drag overlay

| Selector | Element |
|----------|---------|
| `getByTestId('drag-overlay-element')` | Element drag overlay |
| `getByTestId('drag-overlay-section')` | Section drag overlay |
| `getByTestId('drag-overlay-row')` | Row drag overlay |
| `getByTestId('drag-overlay-column')` | Column drag overlay |
| `getByTestId('drag-overlay-element-title')` | Title in drag overlay (`drag-overlay-{type}-title` per type) |

### Viewport & dialogs

| Selector | Element |
|----------|---------|
| `getByTestId('viewport-switcher')` | Viewport switching UI |
| `getByTestId('viewport-picker-trigger')` | The button naming the current viewport (has `data-viewport`) |
| `getByTestId('viewport-picker-dropdown')` | The open menu (viewports + reset scopes) |
| `getByTestId('viewport-picker-option-<key>')` | One viewport row, e.g. `viewport-picker-option-lg` |
| `getByTestId('confirm-dialog')` | Archive/delete confirmation (has `[open]`) |

Prefer the `activateViewport(page, key)` helper in `tests/E2E/helpers/adapter.ts` over
driving the trigger and rows yourself — it no-ops when the viewport is already active.

### ARIA-based locators

```typescript
// Viewport group inside the open menu
page.getByRole('group', { name: 'Viewport size' });

// A viewport row — role is menuitemradio, not button; reset scopes are menuitem
page.getByRole('menuitemradio', { name: 'Medium', exact: true });

// The trigger's accessible name carries the current viewport
page.getByRole('button', { name: 'Viewport: Medium', exact: true });

// Drag handle by element title
page.locator('[data-testid="drag-handle"][aria-label="Move Row A1"]');
```

### Scoping locators to containers

Filter by text content to target specific elements in the hierarchy:

```typescript
const section = page.getByTestId('section-block').filter({ hasText: 'Main Section' });
const row = section.getByTestId('row-block').filter({ hasText: 'Row A1' });
const column = row.getByTestId('column-block').first();
```

## Fixture System

### Existing fixtures

`tests/E2E/Fixture/` is the source of truth; specs load a file by name. At time of writing:

| File | Description |
|------|-------------|
| `ElementTree.yml` | Full hierarchy: page → section → row → columns → content elements (published) |
| `EmptyPage.yml` | Page with no grid content |
| `CollapseTest.yml` | Siblings at every level, plus a second page (draft) |
| `ComplexPage.yml` | Mixed versioned states: published, draft-only, modified (`@draft`) |
| `MultiZone.yml` | MultiZonePage with `main` and `sidebar` zones |
| `MediaElements.yml` / `MediaBlock.yml` | Content with an image (Folder + Image records) |
| `ViewportCascade.yml` | One full-width column with no overrides; the spec sets them through the UI |
| `MobileColumnWidth.yml` | Columns with per-viewport GridSettings overrides |
| `SharedBlocks.yml` | Pages A–C; a section-rooted block placed on A and B, plus an unplaced column-rooted block |
| `UserFormElement.yml` | Form element — loads only in the optional-modules testbed (`tests/E2E/modules/`) |

### Creating a new fixture

Create at `tests/E2E/Fixture/{Name}.yml`. Rows are inserted without `write()`, so no hook runs: nothing is auto-scaffolded and every hook-derived value is stated, as the E2E Fixtures rules in CLAUDE.md describe. Full protocol: `docs/testing/e2e-fixtures.md`. Nothing is registered — the spec names the file.

```yaml
Page:
  '@published': true
  e2e_page:
    Title: 'E2E Feature Test Page'
    URLSegment: 'e2e-feature-test'
    Sort: 1

WeDevelop\Grid\Model\Section:
  '@published': true
  section1:
    Title: 'Main Section'
    Sort: 1
    Zone: main
    Parent: =>Page.e2e_page

WeDevelop\Grid\Model\Row:
  '@published': true
  row1:
    Title: 'First Row'
    Sort: 1
    Parent: =>WeDevelop\Grid\Model\Section.section1

WeDevelop\Grid\Model\Column:
  '@published': true
  col1:
    Title: 'Left Column'
    Sort: 1
    Parent: =>WeDevelop\Grid\Model\Row.row1
    GridSettings: '{"default":{"width":8,"offset":0,"visible":true},"overrides":{}}'

WeDevelop\Grid\Model\ContentElement:
  '@published': true
  leaf1:
    Title: 'Text Block'
    Sort: 1
    Parent: =>WeDevelop\Grid\Model\Column.col1
```

**Conventions:**
- Page URLSegments start with `e2e-` by convention; cleanup is by ledger and class (`FixtureLoader.reset_classes` in `_config/dev.yml`), not by prefix
- Every page states `Sort`; every element `Title` and `Sort`; every Column `GridSettings`
- Use fully qualified class names for model references
- Polymorphic parent: `Parent: =>ClassName.identifier` (the loader fills `ParentID` + `ParentClass`)
- Every page-root element (a `Section`, or a `SharedBlockReference` placed at page root) needs a non-empty `Zone` (e.g., `main`, `sidebar`); elements below a page leave it empty — see the Zones rules in CLAUDE.md
- GridSettings is `{"default": {...}, "overrides": {...}}`; `overrides` holds only the viewports that deviate from `default` (`{}` when none)

### Publish states

| State | YAML |
|-------|------|
| Live (draft + live) | `'@published': true` on the record, or directly under the class for all its records in the file |
| Draft-only | no `@published` |
| Modified | `'@published': true` plus `'@draft': { Title: '… (draft)' }` |
| Image | `SilverStripe\Assets\Folder` (own name, never `Uploads`) + `SilverStripe\Assets\Image` with `Name`, `Title`, `Parent`, `'@source': assets/test-image.png`; link with `MediaImage: =>SilverStripe\Assets\Image.<id>` |

Publishing does not cascade: a published page leaves its sections draft-only unless they carry `@published` too. "Published, then unpublished" cannot be expressed — write the record draft-only.

## Multi-Zone Testing

The `App\MultiZonePage` page type (harness-owned, `.docker/app/src/`) provides two zones: `main` and `sidebar`. Each zone renders its own `GridEditorField`.

```typescript
// Target a specific zone's editor — data-zone sits on the grid-editor element itself
const editors = page.getByTestId('grid-editor');
const mainEditor = editors.and(page.locator('[data-zone="main"]'));
const sidebarEditor = editors.and(page.locator('[data-zone="sidebar"]'));
```

## Authentication

Global setup (`tests/E2E/global.setup.ts`) authenticates as `admin`/`admin` and stores session in `tests/E2E/.auth/admin.json` (`admin-modules.json` for the optional-modules testbed). All specs inherit this via Playwright's `storageState` — no per-spec login needed.

## Execution Model

- `workers: 1`, `fullyParallel: false` — specs run serially
- `retries: 2` in CI, `1` locally; trace captured on first retry
- Chromium locally; Firefox projects are added only in CI (`playwright.config.ts`; the modules config is Chromium-only everywhere)
- Self-signed certs: `ignoreHTTPSErrors: true`
- Base URL from `E2E_BASE_URL` env var or `WEB_PORT` in `.docker/.env`; the modules config reads `MODULES_WEB_PORT` only
- Run specific spec: `npx playwright test specs/{file}`
- Run full suite: `task test-e2e`
