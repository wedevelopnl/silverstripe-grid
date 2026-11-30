import type { APIRequestContext, Page } from '@playwright/test'
import { createFixtureClient, type FixtureIds } from '@wedevelop/e2e'

export type { FixtureIds } from '@wedevelop/e2e'

/**
 * Where the endpoint finds tests/E2E/Fixture/: paths are relative to the
 * harness project root and may not contain `..`, so the module is addressed
 * through its vendor symlink.
 */
const FIXTURE_DIR = 'vendor/wedevelopnl/silverstripe-grid/tests/E2E/Fixture'

/**
 * Fixture client from the wedevelopnl/silverstripe-e2e module, configured for
 * the grid: waits for the grid editor spinner to disappear after navigation.
 */
const client = createFixtureClient({
  editorReadySelector: '[data-testid="grid-editor-loading"]',
  editorReadyTimeout: 15_000,
})

/**
 * Load one file of tests/E2E/Fixture/ (e.g. `ElementTree.yml`), after clearing
 * what earlier loads put in. Returns every record's id, keyed
 * `<Class as written in the fixture>.<identifier>`, such as `Page.e2e_page`.
 */
export function loadFixture(request: APIRequestContext, file: string): Promise<FixtureIds> {
  return client.load(request, { files: [`${FIXTURE_DIR}/${file}`] })
}

/**
 * Clear the dev database: every record a load put in, plus every record of
 * FixtureLoader.reset_classes (Page, GridElement, SharedBlock and their
 * subclasses, see _config/dev.yml) — not just fixture data.
 */
export function resetFixtures(request: APIRequestContext): Promise<void> {
  return client.reset(request)
}

/**
 * Load a fixture file and open the CMS editor of `record`, such as
 * `Page.e2e_page`. Waits for the grid editor to finish loading before returning.
 */
export function loadAndNavigate(page: Page, file: string, record: string): Promise<FixtureIds> {
  return client.loadAndNavigate(page, { files: [`${FIXTURE_DIR}/${file}`] }, record)
}
