import { expect, test } from '@playwright/test'
import { loadFixture, resetFixtures } from '../helpers/fixtures'

/**
 * A short window stands in for a project with many element types: either way
 * the picker's content outgrows the dialog's max-height, and whatever sits
 * below the fold must still be reachable by scrolling. The harness offers two
 * types, so the height leaves the list body room for one row but not both.
 */
const SHORT_WINDOW = { width: 1280, height: 360 }

test.describe('Element type picker', () => {
  test.afterAll(async ({ request }) => {
    await resetFixtures(request)
  })

  test('editor scrolls a picker taller than the window to reach its last entry', async ({
    page,
  }) => {
    await page.setViewportSize(SHORT_WINDOW)
    const fixture = await loadFixture(page.request, 'ContentElements.yml')
    await page.goto(`/admin/pages/edit/show/${fixture['Page.e2e_page']}`)
    await expect(page.getByTestId('grid-editor-loading')).toBeHidden({ timeout: 15_000 })

    await page.getByTestId('add-content-button').first().click()
    const picker = page.getByTestId('element-type-picker')
    await expect(picker).toBeVisible()

    const lastEntry = picker.getByTestId('element-type-option').last()
    await expect(lastEntry).not.toBeInViewport({ ratio: 1 })

    await picker.hover()
    await page.mouse.wheel(0, 1000)

    await expect(lastEntry).toBeInViewport({ ratio: 1 })
  })

  test('editor adds an element by typing its name and pressing Enter', async ({ page }) => {
    const fixture = await loadFixture(page.request, 'ContentElements.yml')
    await page.goto(`/admin/pages/edit/show/${fixture['Page.e2e_page']}`)
    await expect(page.getByTestId('grid-editor-loading')).toBeHidden({ timeout: 15_000 })
    const elementCards = page.getByTestId('element-card')
    await expect(elementCards).toHaveCount(2)

    await page.getByTestId('add-content-button').first().click()
    const picker = page.getByTestId('element-type-picker')
    const search = picker.getByTestId('element-type-picker-search')
    await expect(search).toBeFocused()

    await page.keyboard.type('media')
    await expect(picker.getByTestId('element-type-option').first()).toContainText('Media')
    await page.keyboard.press('Enter')

    await expect(picker).toBeHidden()
    await expect(page.getByTestId('grid-editor-loading')).toBeHidden({ timeout: 15_000 })
    await expect(elementCards).toHaveCount(3)
    // The new block's default title names its type: "Content element 1" had
    // Enter added the wrong match.
    await expect(
      page.getByTestId('element-card-title').getByText('Media 1', { exact: true }),
    ).toBeVisible()
  })

  test('editor steps into the shared block chooser and back to the type picker', async ({
    page,
  }) => {
    const fixture = await loadFixture(page.request, 'ContentElements.yml')
    await page.goto(`/admin/pages/edit/show/${fixture['Page.e2e_page']}`)
    await expect(page.getByTestId('grid-editor-loading')).toBeHidden({ timeout: 15_000 })

    await page.getByTestId('add-content-button').first().click()
    const picker = page.getByTestId('element-type-picker')
    await picker.getByTestId('element-type-picker-shared').click()

    const chooser = page.getByTestId('shared-block-picker')
    await expect(chooser).toBeVisible()
    await expect(picker).toBeHidden()

    await chooser.getByTestId('shared-block-picker-back').click()

    await expect(chooser).toBeHidden()
    await expect(picker.getByTestId('element-type-picker-search')).toBeFocused()
  })
})
