---
description: Available npm and Task (Taskfile) commands for development, testing, and QA
applyTo: "**/*"
---

# Commands

## npm

| Command | Description |
|---------|-------------|
| `npm run build` | Vite production build |
| `npm run dev` | Vite watch mode for development |
| `npm run test` | Run Vitest tests |
| `npm run lint` | Biome lint (JS/TS + CSS, no fix) |
| `npm run lint:fix` | Biome lint with auto-fix |
| `npm run format` | Biome format --write (JS/TS + CSS) |
| `npm run format:check` | Biome format check (no write) |
| `npm run typecheck` | TypeScript type checking |
| `npm run test:watch` | Vitest in watch mode |
| `npm run coverage` | Vitest with coverage report |
| `npm run mutate` | JS mutation testing (Stryker) |
| `npm run i18n:collect` | Collect JS i18n strings |
| `npm run i18n:check` | Dry-run collect + parity check |
| `npm run check:icons` | Fail on any `font-icon-*` class the admin font does not define |
| `npm run knip` | Fail on any unused frontend file, export or npm dependency (`knip.json`) |
| `npm run test:e2e` | Run Playwright E2E tests |
| `npm run test:e2e:ui` | Playwright with interactive UI |
| `npm run test:e2e:debug` | Playwright in debug mode |
| `npm run test:e2e:modules` | Playwright against the optional-modules testbed (`playwright.modules.config.ts`) |
| `npm run docs:screenshots` | Regenerate `docs/images/` from the `DocsPage.yml` fixture (separate config; not part of `test:e2e`) |
| `npm run qa` | Full QA: lint + format:check + typecheck + knip + test + i18n:check + check:icons + vite build |

## PHP (via Task — requires Docker)

Run with [Task](https://taskfile.dev) (`task <name>`). Install: `brew install go-task/tap/go-task` (see https://taskfile.dev/installation). List all tasks with `task --list`.

| Command | Description |
|---------|-------------|
| `task up` | Start Docker services (build if needed) |
| `task up-modules` | Start the optional-modules testbed (Fluent + userforms + admin toolbar + keys-for-cache + focuspoint) on `MODULES_WEB_PORT` |
| `task down` | Stop Docker services |
| `task destroy` | Stop services and remove volumes |
| `task build` | Build Docker images without starting |
| `task test` | Run all tests (PHP unit + integration + functional + JS) |
| `task test-unit` | Run PHP unit tests (no database/framework) |
| `task test-integration` | Run PHP integration tests (full SilverStripe env) |
| `task test-functional` | Run PHP functional tests (HTTP/controller tests) |
| `task test-modules` | Run integration + functional + fluent + userforms + admintoolbar + keysforcache + focuspoint tests in the optional-modules env (Fluent + userforms + admin toolbar + keys-for-cache + focuspoint installed) |
| `task test-js` | Run JavaScript tests (Vitest, no Docker needed) |
| `task coverage` | Merged PHP coverage report (HTML + Clover) |
| `task coverage-unit` | PHP unit test coverage only |
| `task coverage-integration` | PHP integration test coverage only |
| `task coverage-functional` | PHP functional test coverage only |
| `task coverage-js` | JavaScript test coverage (Vitest) |
| `task coverage-check` | Check PHP coverage meets the 90% minimum threshold |
| `task mutate` | PHP mutation testing (Infection) |
| `task mutate-js` | JS mutation testing (Stryker) |
| `task analyse` | Run PHPStan static analysis |
| `task analyse-php85` | PHPStan with the analysis target pinned to PHP 8.5 (forward-compat pass, in addition to the 8.3-range primary) |
| `task relock` | Regenerate both container composer locks (follows SS6.x) |
| `task verify-lock` | Fail if the committed lock no longer covers the module's requires |
| `task rector` | Run Rector refactoring (applies changes) |
| `task rector-dry` | Run Rector in dry-run mode (preview only) |
| `task class-leak` | Fail on any class in `src/` that nothing references |
| `task test-e2e` | Run Playwright E2E tests (requires Docker) |
| `task test-e2e-modules` | Run `tests/E2E/modules/` against the optional-modules testbed |
| `task test-e2e-ui` | Playwright E2E with interactive UI |
| `task flush` | Clear SilverStripe cache |
| `task dev-build` | Run dev/build to rebuild database and manifest |
| `task seed-fixture` | Seed the dev DB with an E2E fixture file (`FIXTURE=<File>.yml` from `tests/E2E/Fixture/`, default `ComplexPage.yml`; idempotent) |
| `task flush-modules` / `dev-build-modules` / `seed-fixture-modules` | Same as the unsuffixed task, against the optional-modules testbed |
| `task qa` | Full QA suite (PHPStan 8.3 + 8.5 + Rector + class-leak + PHP coverage + JS QA (incl. knip) + i18n + icons, parallel) |
| `task qa-js` | JavaScript QA (Biome + typecheck + knip + Vitest + vite build) |
