---
description: Project architecture, directory structure, key files, testing, and static analysis
applyTo: "**/*"
---

# Architecture

```
_config/              # YAML config (DI bindings incl. the hierarchy validators, grid adapter, optional-module integrations)
templates/            # SilverStripe .ss templates (element holders + form fields)
src/                  # PHP source (PSR-4: WeDevelop\Grid\)
src/Adapter/          # Grid framework adapters: GridAdapter base class + framework presets (Bootstrap, Tailwind)
src/Contract/         # Interfaces (GridAdapterInterface, ContentLayoutAdapterInterface, ContainerInterface, ReorderValidatorInterface, UnavailableElementInterface)
src/Controllers/      # API controllers: GridApiController (abstract base — CSRF gate, draft lookups, NodeRef resolution) + GridController (page elements, /admin/grid) + SharedBlockController (block library, /admin/grid-shared-blocks)
src/Factory/          # Factories (GridAdapterFactory, GridAdapterResolver — selects the adapter from SS_GRID_ADAPTER)
src/Model/            # Element models (GridElement, Section, Row, Column, ContentElement, MediaElement, SharedBlock, SharedBlockReference) + ContainerElementTrait + GridZoneList (`$GridZone`'s self-rendering root list)
src/Extensions/       # SilverStripe extensions (GridPageExtension, MediaExtension + its side-by-side subclass BlockMediaExtension, FluentGridPageExtension, FluentSharedBlockExtension)
src/Forms/            # Form field implementations (GridEditorField, GridSettingsField — a Column's per-viewport settings, ColumnWidthPickerField — the "Content column width" tiles, GridAwareVersionFormFactory) + the library's GridField add control (GridFieldAddSharedBlockButton) and its detail-form handler (SharedBlockItemRequest — the delete actions: two for a placed block, one for an unplaced one)
src/Migration/        # SS5→SS6 migration (DTOs, strategies, tasks, services); src/Migration/Service/ holds GridMigrationService (orchestration), DraftHierarchyWriter, LivePublisher, PageGridFlagWriter, LegacyPageDiscovery, LegacyElementReader, LegacyDataReader (facade), AfterMigrateHook (fires `onAfterMigrate`), ElementNumberingGuard (new IDs above legacy IDs); src/Migration/Model/ holds MigratedFirstCopy (stored legacy element → first new copy)
src/Admin/            # ModelAdmin screens (SharedBlockAdmin — the shared block library)
src/AdminToolbar/     # Optional wedevelopnl/silverstripe-admintoolbar integration (GridMenu — class_exists()-guarded; templates under templates/WeDevelop/Grid/AdminToolbar/, styles in client/src/styles/admin-toolbar-menu.css)
src/UserForms/          # Optional silverstripe/userforms integration (UserFormElement — trait_exists()-guarded, inert stand-in declared when userforms is absent; UserFormRouteExtension + UserFormElementController serve /{page}/grid-form/{id}; UserFormElementResolver; SubmittedFormHostPageExtension + UserFormEmailDataExtension record the host page). Config: _config/userforms.yml (classexists-guarded)
src/Reports/          # CMS reports (GridElementReport, SharedBlockReport)
src/Value/            # Value objects, DTOs, and request objects (NodeRef, NodeType, ElementStatus, GridNode, Result, MigrationIdMap, ...)
src/Service/          # Domain services (GridTreeService, GridNodeMapper, ElementPlacementService, GridElementService, GridSettingsService, GridSettingsResolver, TitleGenerator, RequestBodyParser, ColumnClassResolver, GridAwareDeleteLocalisationPolicy, SharedBlockService, SharedBlockUsageResolver, LocalisedSubtreeCloner, SharedBlockLocaliser, LocaleScope — runs an operation in every Fluent locale, GridZoneResolver, Transactional — rolls a transaction back on an err Result)
src/Task/OneTime/     # One-time upgrade tasks, namespaced per release (Beta4\BackfillGridZoneTask — the Zone hoist back-fill; Beta5\RepairGridZoneTask — repairs rows breaking the Zone invariant, refuses to run before the back-fill, with its raw-row helpers StageTable + StageRow; Beta6\RepairSharedBlockPlacementsTask — removes placements whose block is gone, every stage and locale; ReadsDatabaseSchema — the `dbSchema()` trait all three share)
src/Validation/       # Write-time + reorder-time validation (HierarchyValidationExtension, HierarchyValidationService, HierarchyValidatorInterface, ReorderValidator, PlacementRulesTrait — the rules both share, GridSettingsFieldValidator)
src/Exception/        # Domain exceptions (GridDomainException, InvalidGridValueException)
src/ORM/FieldType/    # Custom DB field types (DBGridSettings composite field)
src/Repository/       # Repository interfaces + ORM implementations (GridElementRepositoryInterface, OrmGridElementRepository)
tests/Support/        # PHPUnit support classes (ReseedParatestWorkers — see PHP Testing)
tests/Unit/           # PHPUnit unit tests (no DB/framework)
tests/Integration/    # PHPUnit integration tests (full SS env)
tests/Functional/     # PHPUnit functional tests (HTTP/controller)
tests/E2E/            # Playwright E2E tests
tests/E2E/Fixture/    # YAML fixtures for E2E test data
tests/E2E/specs/      # E2E test specs
tests/E2E/modules/    # E2E specs needing an optional module (userforms, admin toolbar); run by test-e2e-modules against app-modules, NOT by test-e2e
tests/E2E/helpers/    # Shared E2E test utilities
tests/E2E/screenshots/ # Doc screenshot captures (npm run docs:screenshots); NOT run by test-e2e
client/src/           # Frontend source (React/TS/CSS): js/ + styles/
client/src/js/        # React/TS source
client/src/js/api/    # API client layers (client, endpoints, config, errors)
client/src/js/boot/   # Component registration
client/src/js/bridge/ # SilverStripe CMS integration (entwine, Injector)
client/src/js/bundles/ # Entry points
client/src/js/components/ # React components
client/src/js/hooks/  # React hooks, query keys, TanStack Query, mutations
client/src/js/state/  # Cross-component state modules (activeViewport)
client/src/js/types/  # Valibot schemas, TypeScript types
client/src/js/utils/  # Frontend utility functions
client/src/js/testing/ # Test infrastructure (factories, helpers, mocks)
client/src/js/i18n/   # Internationalization utilities
client/src/styles/    # Plain modern CSS (native nesting; tokens + fonts + a11y + typography + surfaces + publish-status are the shared layer). Class names are flat kebab-case (ssgrid-block-part; no BEM __/--); state/variants live on data-/aria- attributes; shared treatments are utility classes composed in className (ssgrid-card-surface, ssgrid-title, ssgrid-focus-ring, ssgrid-type-icon-chip, ssgrid-popover-*), parameterized via --ssgrid-* custom properties
client/fonts/         # Self-hosted Poppins woff2 subsets + OFL licence; copied to client/dist/fonts/ at build
client/dist/          # Vite build output (exposed, created by build)
client/js/            # Hand-written, unbundled admin-chrome scripts (shared-block-add.js) — required by the PHP field that renders their markup, never imported by the editor bundle
lang/                 # PHP translations (en.yml, nl.yml); the editor's JS strings live in client/lang/
scripts/              # Build scripts (i18n collection, parity checks)
.claude/              # Agent tooling: project skills (dnd-guide, e2e-test-reference, grid-adapter-scaffold, react-best-practices), hooks (see Gotchas → Tooling), the silvana agent
phpstan/stubs/        # PHPStan stubs (e.g. AdminController.stub)
.github/workflows/    # CI: ci.yml (js-qa, static-analysis, php-qa matrix, e2e matrix) + relock.yml (weekly harness lock refresh)
.docker/              # Docker dev env: Caddy + PHP + MySQL 8
.docker/app/src/      # Harness-owned page types (App\MultiZonePage — the E2E multi-zone page); COPYed to /app/src at image build
docs/                 # User documentation; docs/README.md is the index; fluent.md, migration.md at top level
docs/usage/           # Usage guides (grid-editor, shared-blocks, custom-elements, templates, i18n, keys-for-cache, userforms)
docs/architecture/    # Architecture documents (backend, drag-and-drop, grid-adapter, shared-blocks)
docs/testing/         # Testing protocol docs (e2e-fixtures)
docs/images/          # Generated doc screenshots — regenerate, never hand-edit
```

- PSR-4 namespace: `WeDevelop\Grid\` → `src/`
- Frontend: React 18, TypeScript 6, Vite 8, plain modern CSS (no Sass)
- Key frontend libs: dnd-kit (drag & drop), TanStack Query (data fetching), Valibot (validation)
- Testing: Vitest + React Testing Library (jsdom), PHPUnit 12, Playwright (E2E)
- Node: >=26 (pinned to 26.13.0 in `.nvmrc`)
- Docker dev env: Caddy + PHP + MySQL 8 (see `.docker/`)

## Key Files

- `vite.config.mts` — Build config + Vitest test config, `@` alias → `client/src/js`
- `tsconfig.json` — TypeScript config
- `playwright.config.ts` — Playwright E2E test config (base URL from `WEB_PORT` in `.docker/.env`; throws at load time without it)
- `playwright.modules.config.ts` — Optional-modules testbed config (`MODULES_WEB_PORT`, `tests/E2E/modules/`, its own admin session file). Separate file for the same reason as the docs config below. Docs captures tagged `@modules` run there too.
- `playwright.docs.config.ts` — Doc screenshot config. Separate file on purpose: `task test-e2e` runs `npx playwright test` with no project filter, so a screenshot project in the main config would rewrite `docs/images/` on every E2E run.
- `stryker.config.mjs` — Stryker JS mutation testing config
- `Taskfile.yml` — Docker-based PHP test/coverage commands (run via [Task](https://taskfile.dev))
- `.docker/compose.yml` — Docker service definitions
- `.docker/env.sh` — Generates `.docker/.env` with deterministic ports
- `.docker/app/infection.json5` — Infection mutation testing config
- `.docker/app/phpstan.neon.dist` — PHPStan config (level max + Silverstan + 100% type coverage)
- `.docker/app/phpstan-php85.neon.dist` — PHPStan config with the analysis target pinned to PHP 8.5
- `.docker/app/rector.php` — Rector config (curated rule set, see "Rector" section below)

## PHP Testing

- PHPUnit 12 — runs inside Docker via `task test`, through paratest (`vendor/bin/paratest`, one worker per core) in every Task target and in CI
- Never remove `Tests\Support\ReseedParatestWorkers` (registered in `phpunit.xml.dist`): paratest seeds every worker's `mt_rand` identically, and SilverStripe names temp DBs `time()` + `rand()` — without the reseed, workers collide on, or silently share, one temp database
- PHPUnit config: `.docker/app/phpunit.xml.dist` (defines `unit`, `integration`, `functional`, `fluent`, `userforms`, `admintoolbar`, `keysforcache` and `focuspoint` testsuites — the last five run in `app-modules` only, selected via `--testsuite` flag). COPYed into the image at build, **not** volume-mounted — after editing, rebuild with `task build` or push it with `docker compose -f .docker/compose.yml cp .docker/app/phpunit.xml.dist app:/app/phpunit.xml.dist` (and the same to `app-modules`)
- `$fixture_file` YAML loads through `wedevelopnl/silverstripe-fixtures`' `FixtureTestState`, switched on by the harness-only `.docker/app/_config/fixtures.yml` (COPYed at build, like `phpunit.xml.dist`): rows are inserted without `write()` (state every value a hook would fill in), and a test class ends with the loader's ledger reset over `FixtureLoader.reset_classes` (`_config/dev.yml`), not by emptying every table. Delete that file (in both containers, then flush) to fall back to the framework's loader
- `failOnRisky` + `failOnWarning` are on: a test that asserts nothing fails the run rather than being reported as risky and exiting 0
- Test namespace: `WeDevelop\Grid\Tests\` → `tests/` (mirrors the subdirectory: `Tests\Functional\Controllers` → `tests/Functional/Controllers/`)

## Static Analysis

- PHPStan level max with Silverstan (SilverStripe-aware rules)
- 100% type coverage enforced: return, param, property, constant; `declare(strict_types=1)` is enforced by Rector (`DeclareStrictTypesRector` via `rectorPreset`)
- Runs inside Docker via `task analyse`

## Class Leak

- `tomasvotruba/class-leak` over `src/`; args live in the `CLASS_LEAK` var in `Taskfile.yml` (no config file). QA gate via `qa-class-leak`; CI via `task class-leak`
- Parses PHP only — a class reached solely through YAML or manifest discovery reads as unused. New YAML-only Injector binding with no skipped parent type → add its FQCN as a `--skip-type`
- `--skip-type` resolves via `is_a()` → must run inside the container, where the framework autoloads
- Tests are not scanned: a class only tests reference is still reported

## Knip

- Frontend counterpart of class-leak: unused files, exports, exported types and npm deps. Config `knip.json`; `npm run knip`, in `npm run qa`, `task qa`/`qa-js` (`qa-knip`) and CI `js-qa`
- Two runs: default (everything incl. tests; `--no-config-hints`, because it calls the `bundle.ts!` entry redundant) + `--strict` (production: only `!`-suffixed `entry`/`project` patterns). Shipped source → `!` suffix, tests → none
- knip LOADS the Playwright configs, which throw without `.docker/.env` → run `.docker/env.sh` first (no Docker needed; the `js-qa` CI job does)
- Strict fails on an export only tests import. A test seam used inside its own file → `@internal` in its JSDoc; no production caller at all → delete the code and its tests. Never `@internal` dead code to make the check pass
- A file loaded outside the JS import graph (PHP, Docker, a regex `testMatch`, a tool's path option) → add it to `knip.json` `entry`; a dependency run only by hand → `ignoreDependencies`. Document the reason in `CONTRIBUTING.md`, since JSON has no comments
- `client/src/js/types/*.ts` are entries: `vite-plugin-dts` ships them to consumers as `.d.ts`, so their exports are public API — never strip an export there to satisfy knip

## Rector

- Config: `.docker/app/rector.php` (COPYed into the image at build, **not** volume-mounted — after editing, rebuild the image with `task build` or push the file with `docker compose -f .docker/compose.yml cp .docker/app/rector.php app:/app/rector.php`)
- Scope: `src/` only (tests are excluded)
- Enforced as a QA gate: the internal `qa-rector` task runs `rector process --dry-run` inside `task qa` and fails the build if any rule would change a file
- Workflow: contributors run `task rector` locally to apply fixes, commit the result, then push
- Curated rule set — `codingStyle` prepared set is **not** enabled. The following rule is explicitly skipped via `withSkip()`:
  - `ExplicitNullableObjectInstanceRector` (Rector 2.8 successor of `FlipTypeControlToUseExclusiveTypeRector`) — `$x !== null` on a typed `?Foo` is more honest about intent than `$x instanceof Foo`
- Post-increment stays the convention; Rector 2.8 deprecated `PostIncDecToPreIncDecRector`, so it no longer needs a skip
