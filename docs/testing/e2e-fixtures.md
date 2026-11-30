# E2E Fixture Protocol

Playwright specs load their test data through a dev-only HTTP endpoint that inserts YAML fixture files into the database in bulk. The endpoint and the Playwright client come from the [`wedevelopnl/silverstripe-e2e`](https://packagist.org/packages/wedevelopnl/silverstripe-e2e) module (a dev dependency); loading and clearing are done by [`wedevelopnl/silverstripe-fixtures`](https://packagist.org/packages/wedevelopnl/silverstripe-fixtures), which it requires. The grid supplies the fixture files (`tests/E2E/Fixture/`) and the reset scope (`_config/dev.yml`). This guide covers the fixture format, the endpoint, and the conventions every fixture follows.

## Architecture

```
Playwright spec
  │  await loadFixture(page.request, 'ElementTree.yml')
  │
  ▼
POST /dev/e2e-fixtures/load  file[]=vendor/wedevelopnl/silverstripe-grid/tests/E2E/Fixture/ElementTree.yml
  │  (WeDevelop\E2e\Fixtures\FixtureController, dev-only)
  └── WeDevelop\Fixtures\FixtureLoader::reload()   — one transaction:
       ├── reset()  — deletes every record the last loads inserted (the FixtureLedger table),
       │              plus every record of reset_classes, on both stages
       └── load()   — validates the files, then inserts each table's rows with multi-row
                      INSERTs; no write(), so no write hook runs
  ◀── { "success": true, "fixtures": { "Page.e2e_page": 42, "WeDevelop\\Grid\\Model\\Section.section1": 108, … } }
```

Every load is idempotent: it clears first, so re-running the same (or a different) fixture never stacks residue from a previous run. A load that fails — an invalid file, a database error — leaves the earlier data as it was.

## HTTP contract

### `POST /dev/e2e-fixtures/load`

Loads one or more fixture files (`file[]`) and/or every `.yml` file directly in a directory (`dir[]`), together: references resolve across all of them. Paths are relative to the harness project root (`/app` in the container) and may not contain `..`, so the grid's fixtures are addressed through the module's vendor symlink:

```bash
curl -k -X POST \
  --data-urlencode "file[]=vendor/wedevelopnl/silverstripe-grid/tests/E2E/Fixture/ElementTree.yml" \
  https://localhost:<WEB_PORT>/dev/e2e-fixtures/load
```

Returns the id of every record loaded, keyed by the class as written in the fixture and the record's identifier:

```json
{
  "success": true,
  "fixtures": {
    "Page.e2e_page": 42,
    "WeDevelop\\Grid\\Model\\Section.section1": 108,
    "WeDevelop\\Grid\\Model\\Column.col1": 110
  }
}
```

A refused path or a fixture with a mistake answers `400 { "success": false, "error": "…", "problems": ["…"] }`, with one problem per file, record and field.

### `POST /dev/e2e-fixtures/reset?confirm=1`

Deletes every record the loads since the last reset inserted, **plus every record of the `FixtureLoader.reset_classes` config in `_config/dev.yml`, and of their subclasses, on both stages** — currently `Page`, `WeDevelop\Grid\Model\GridElement` and `WeDevelop\Grid\Model\SharedBlock`. The ledger alone would miss what a spec creates by driving the CMS — a page, an element, a shared block converted from a section, a placement whose page a crashed run took with it — so those classes are declared.

The consequence is a constraint on the database you point the suite at: **content you authored yourself in a declared class is deleted too.** `task seed-fixture` seeds this same dev DB, so treat its page tree, grid elements and shared block library as disposable. Files are outside the scope: a reset deletes the fixture's `File`/`Image` records but never a file on disk.

The `confirm=1` query parameter is required so an accidental request cannot wipe the dev database. Any method but `POST` answers `405`.

### Gate

Both routes run only when `Director::isDev()` is `true`. They are not available in `test`, `live`, or any other environment. Defence in depth: `canInit()` blocks route registration, and `init()` `httpError(404)`s even if the route is somehow reached.

## Fixture format

Fixtures use the framework's YAML shape with a few loader keys (`@published`, `@draft`, `@source`); see the [silverstripe-fixtures README](https://github.com/wedevelopnl/silverstripe-fixtures) for the full format. Example (`tests/E2E/Fixture/ElementTree.yml`, shortened):

```yaml
Page:
  '@published': true
  e2e_page:
    Title: 'E2E Grid Test Page'
    URLSegment: 'e2e-grid-test'
    Sort: 1

WeDevelop\Grid\Model\Section:
  '@published': true
  section1:
    Title: 'Main Section'
    ShowTitle: 1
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
    GridSettings: '{"default":{"width":12,"offset":0,"visible":true},"overrides":{}}'

WeDevelop\Grid\Model\ContentElement:
  '@published': true
  leaf1:
    Title: 'Text Block'
    Sort: 1
    Parent: =>WeDevelop\Grid\Model\Column.col1
```

### State every value

Rows are inserted without `write()`, so **no write hook runs**. Whatever the CMS would compute on save has to be in the YAML:

| Hook in the CMS | In a fixture |
|-----------------|--------------|
| `SiteTree` numbers a page's `Sort` and derives its `URLSegment` | `Sort` (1, 2, … in file order) and `URLSegment` on every page |
| `GridElement::onAfterWrite()` scaffolds a Row under a Section and a Column under a Row | Declare every child yourself — nothing is scaffolded, so nothing is duplicated either |
| `GridElement::onBeforeWrite()` gives an element a `"{type} {count}"` title and the next `Sort` | `Title` and `Sort` on every element |
| `Column::onBeforeWrite()` fills `GridSettings` with a full-width default | `GridSettings` on every column |
| `File::onBeforeWrite()` titles a file after its name | `Title` on every file |

References resolve across the whole load, so record order in the file does not matter; the fixtures keep the top-down order (page → section → row → column → leaf) because it reads like the tree.

### Required fields per element type

| Class | Required fields |
|-------|----------------|
| `Page` (or any `SiteTree` subclass) | `Title`, `URLSegment` (`e2e-` prefix by convention), `Sort` |
| `Section` | `Title`, `Sort`, `Zone`, `Parent` (→ page) |
| `Row` | `Title`, `Sort`, `Parent` (→ section) |
| `Column` | `Title`, `Sort`, `Parent` (→ row), `GridSettings` (JSON string) |
| Content element | `Title`, `Sort`, `Parent` (→ column) |

`Parent: =>Class.identifier` fills both `ParentID` and `ParentClass` of the polymorphic has_one. Write the relation name; `ParentID: =>…` refuses the load.

### Published, draft-only and modified records

| State | YAML |
|-------|------|
| Published (draft and live) | `'@published': true` on the record, or directly under the class as the default for that file's records of the class |
| Draft-only | no `@published` (or `false`) |
| Modified (published, with a draft change) | `'@published': true` plus `'@draft': { Title: '…' }` holding the draft values |

Publishing is **not** recursive: a published page does not publish its sections. Give every record that should be live its own `@published` — in practice a class-level default when the whole file is published. A record missing it turns draft-only under a live owner, which fails far from its cause. "Published, then unpublished" cannot be expressed; such a record is draft-only (`ComplexPage.yml`'s `section2`, unpublished with its subtree because a live delete cascades through `$cascade_deletes`). A shared block placed on a published page stays draft-only unless it is published itself — the placement owns nothing.

### Images and files

A `File`, `Image` or `Folder` is a record like any other; `@source` names the file to put in the asset store, relative to the fixture file:

```yaml
SilverStripe\Assets\Folder:
  '@published': true
  e2e_images:
    Name: e2e-fixture-images
    Title: e2e-fixture-images

SilverStripe\Assets\Image:
  '@published': true
  test_image:
    Name: test-image.png
    Title: 'test image'
    Parent: =>SilverStripe\Assets\Folder.e2e_images
    '@source': assets/test-image.png
```

Link it from the element with `MediaImage: =>SilverStripe\Assets\Image.test_image`. Give fixture files a folder of their own: the loader refuses a name the site already has, and a database that ran the old loader holds `Uploads/test-image.png`.

### GridSettings inline

`Column.GridSettings` accepts the serialized JSON form — the same value `DBGridSettings` writes. Keep the JSON minimal: the `overrides` map holds only viewports that deviate from `default`; with none, write `"overrides":{}`.

### The `e2e-` URLSegment prefix

Cleanup does not key off the prefix — the ledger and `reset_classes` decide what a reset deletes. Keep using it anyway: it is how a fixture page reads as fixture data at a glance in the CMS, and specs build front-end addresses from it.

What you **must** do when a fixture introduces a new page type is keep it inside `reset_classes`, since specs create pages of the same types in the CMS. The match is polymorphic, so any `Page` subclass is already covered; a type descending straight from `SiteTree` is not, and needs its own entry in `_config/dev.yml`. The `testResetClassesCoverEveryFixturePageType` guard test fails loudly if you forget, and `testFixtureLoadsThroughTheEndpoint` loads every file in `tests/E2E/Fixture/` through the endpoint.

## Playwright helpers

`tests/E2E/helpers/fixtures.ts` wraps the module's client:

| Helper | Does |
|--------|------|
| `loadFixture(request, 'ElementTree.yml')` | Loads one file of `tests/E2E/Fixture/`; returns the ids (`FixtureIds`) |
| `loadAndNavigate(page, 'ElementTree.yml', 'Page.e2e_page')` | Loads, opens that page's CMS editor, waits for the grid editor to finish loading |
| `resetFixtures(request)` | Clears, as described above |

The loader returns ids only. Specs take a page's id from the map and build front-end addresses from the `URLSegment` the fixture states:

```ts
import { test } from '@playwright/test'
import { loadFixture } from '../helpers/fixtures'

test('…', async ({ page }) => {
  const fixture = await loadFixture(page.request, 'ElementTree.yml')
  await page.goto(`/admin/pages/edit/show/${fixture['Page.e2e_page']}`)
  const columnId = fixture['WeDevelop\\Grid\\Model\\Column.col1']
  // …
  await page.goto('/e2e-grid-test') // live; '/e2e-grid-test?stage=Stage' for draft
})
```

Use `page.request`, not the bare `request` fixture, when the spec navigates afterwards: it shares the browser context's cookies and user agent.

## Seeding by hand

`task seed-fixture FIXTURE=ComplexPage.yml` (default `ComplexPage.yml`) loads a file of `tests/E2E/Fixture/` into the running dev database through the same endpoint, and prints where to open the CMS; `task seed-fixture-modules` does the same against the optional-modules testbed. It clears first, like every load.

## The docs fixture

`tests/E2E/Fixture/DocsPage.yml` is loaded by no spec. It backs `npm run docs:screenshots`, which regenerates the images in `docs/images/` used by the README and the [grid editor guide](../usage/grid-editor.md). Re-run that command if you change the page it produces.

## Fixtures for optional modules

The base `app` testbed installs no optional module. A spec that needs one (userforms, Fluent, the admin toolbar) lives under `tests/E2E/modules/` and runs against the optional-modules testbed through its own config. A fixture whose YAML names an optional module's classes (`UserFormElement.yml`) is loaded only from there — the base testbed refuses it for the unknown classes:

```bash
task test-e2e-modules   # starts app-modules if needed, then runs playwright.modules.config.ts
```

That config logs in as admin with its own session file, since the testbed has its own database. A visitor journey opts out with `test.use({ storageState: { cookies: [], origins: [] } })`. Like every fixture load, the run wipes the testbed's pages and shared blocks.

`npm run docs:screenshots` needs both testbeds up: captures tagged `@modules` (the admin toolbar menu) run against the optional-modules one.

## Multi-zone fixtures

Pages with multiple zones use `App\MultiZonePage` instead of `Page`. Like `Page`, this is a page type of the Docker test harness (`.docker/app/src/MultiZonePage.php`), not of the module — it adds two `GridEditorField` instances (`main` + `sidebar`) in its CMS fields. Fixtures reference it directly, and its records are keyed `App\MultiZonePage.<identifier>` in the returned ids:

```yaml
App\MultiZonePage:
  '@published': true
  e2e_multi_zone_page:
    Title: 'Multi Zone Page'
    URLSegment: 'e2e-multi-zone'
    Sort: 1
```

Sections then pick their zone via the `Zone` field (`main` or `sidebar`). See `tests/E2E/Fixture/MultiZone.yml` for a worked example.

## Writing a new fixture: checklist

- [ ] New YAML file under `tests/E2E/Fixture/<Name>.yml`
- [ ] Every page has `URLSegment` (`e2e-` prefix) and `Sort`, and its class is under `reset_classes`
- [ ] Every element has `Title`, `Sort` and `Parent`; every Section at page root a `Zone`; every Column `GridSettings`
- [ ] Every container's children declared — nothing is scaffolded
- [ ] `'@published': true` on every record the spec needs live, not only on the page
- [ ] Verify locally: `task seed-fixture FIXTURE=<Name>.yml`
- [ ] Load it from the spec with `loadFixture()` / `loadAndNavigate()`

## Troubleshooting

**`400` with a list of problems** — the loader validated the file and names each mistake with its file, record and field: an unknown field or class, a reference to an identifier that does not exist, `ParentID: =>…` instead of `Parent: =>…`, `@draft` on a record that is not published.

**"My section is missing on the live page"** — the page is `@published` but the section (or its row, column, leaf) is not. Publishing does not cascade; give each record its own.

**"The image refuses to load"** — another record already holds that name in that folder, or the folder is one the site already has. Give fixture files their own folder.

## See also

- [Backend Architecture — CMS Integration](../architecture/backend.md#cms-integration) — `GridPageExtension` setup
- `vendor/wedevelopnl/silverstripe-fixtures/README.md` — the full fixture format and its limits
- `vendor/wedevelopnl/silverstripe-e2e/README.md` — the endpoint and the Playwright client
- `_config/dev.yml` — the grid's `reset_classes`
- The `e2e-test-reference` skill (if available) — spec authoring helpers, test selectors
