import { expect, test } from '@playwright/test'
import { loadFixture, resetFixtures } from '../helpers/fixtures'

/**
 * End-to-end user journey: a content editor opens an element's edit
 * form and navigates to the History tab to see the version timeline.
 *
 * Uses ComplexPage.yml, whose modified leaf has two versions (published,
 * then a draft change), so the history viewer has entries to display.
 */
test.describe('Element history — version timeline on element detail form', () => {
  test.afterAll(async ({ request }) => {
    await resetFixtures(request)
  })

  test('editor opens element edit form and sees version history', async ({ page }) => {
    const fixture = await loadFixture(page.request, 'ComplexPage.yml')
    const leafId = fixture['WeDevelop\\Grid\\Model\\ContentElement.modified_leaf']

    await test.step('Navigate to element edit form', async () => {
      await page.goto(
        `/admin/pages/edit/EditForm/${fixture['Page.e2e_page']}/field/GridEditor/item/${leafId}/edit`,
      )
      await page.getByRole('textbox', { name: 'Title', exact: true }).waitFor({ timeout: 15_000 })
    })

    await test.step('Open the History tab', async () => {
      await page.getByRole('tab', { name: 'History', exact: true }).click()
      // SilverStripe's versioned-admin renders the timeline as an ARIA table
      // (role=table > role=row > role=cell), so we locate it by role rather
      // than by its internal class names.
      await expect(page.getByRole('table')).toBeVisible({ timeout: 15_000 })
    })

    await test.step('Verify version rows exist', async () => {
      // Version rows are the table's data rows (every row except the header,
      // which is the one carrying column headers).
      const versionRows = page
        .getByRole('table')
        .getByRole('row')
        .filter({ hasNot: page.getByRole('columnheader') })
      await expect(versionRows.first()).toBeVisible({ timeout: 15_000 })

      // modified_leaf was published (v1) then modified (v2) — at least 2 versions.
      expect(await versionRows.count()).toBeGreaterThanOrEqual(2)
    })
  })
})
