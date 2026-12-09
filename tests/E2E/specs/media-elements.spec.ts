import { expect, test } from '@playwright/test'
import { loadFixture, resetFixtures } from '../helpers/fixtures'
import { selectChosenValue } from '../helpers/forms'

test.describe('Media elements', () => {
  test.afterAll(async ({ request }) => {
    await resetFixtures(request)
  })

  test('content editor configures media layout and verifies frontend rendering', async ({
    page,
  }) => {
    const fixture = await loadFixture(page.request, 'MediaElements.yml')
    await page.goto(`/admin/pages/edit/show/${fixture['Page.e2e_page']}`)
    await expect(page.getByTestId('grid-editor-loading')).toBeHidden({ timeout: 15_000 })

    await test.step('Verify fixture loaded with image attached', async () => {
      const elementCards = page.getByTestId('element-card')
      await expect(elementCards).toHaveCount(2)
      const cardTitles = page.getByTestId('element-card-title')
      await expect(cardTitles).toHaveText(['Media Element', 'Text Element'])

      // Open the media element edit form
      await elementCards.first().click()
      await expect(page).toHaveURL(
        /\/admin\/pages\/edit\/EditForm\/\d+\/field\/GridEditor\/item\/\d+\/edit/,
      )
      await page.getByRole('textbox', { name: 'Title', exact: true }).waitFor({ timeout: 15_000 })

      // Navigate to Media tab and verify the image is attached. SilverStripe's
      // UploadField renders the file's action controls (View / Remove) as soon
      // as a file is present — and before it asynchronously fills in the file's
      // name and size — so the Remove button is the stable, user-visible signal
      // that the fixture attached an image.
      await page.getByRole('tab', { name: 'Media', exact: true }).click()
      const mediaPanel = page.getByRole('tabpanel', { name: 'Media' })
      await expect(mediaPanel.getByRole('button', { name: 'Remove', exact: true })).toBeVisible({
        timeout: 15_000,
      })
    })

    await test.step('Verify MediaType toggles VideoCustomThumbnail visibility', async () => {
      // We're already on the Media tab from Step 1
      const videoThumbnailHolder = page.locator('[id$="_VideoCustomThumbnail_Holder"]')

      // Initial state: fixture sets MediaType=image, so VideoCustomThumbnail is hidden
      await expect(videoThumbnailHolder).toBeHidden()

      // Switch to video — VideoCustomThumbnail becomes visible
      await selectChosenValue(page, 'MediaType', 'video')
      await expect(videoThumbnailHolder).toBeVisible()

      // Switch back to image — VideoCustomThumbnail is hidden again
      await selectChosenValue(page, 'MediaType', 'image')
      await expect(videoThumbnailHolder).toBeHidden()
    })

    await test.step('Verify column width picker UX behavior', async () => {
      await page.getByRole('tab', { name: 'Layout', exact: true }).click()

      // The picker renders one radio per width option, labelled with the split
      // read media-first ("8/4 (media/content)") to match the option's diagram.
      // The radio's accessible name repeats that label, so we match the ratio
      // as a substring via regex rather than an exact string. The radios are
      // visually hidden (opacity:0) and toggled by clicking the visible label
      // text, so we drive the selection by clicking that text.
      const fullWidthOption = page.getByRole('radio', { name: /Full width/ })
      const splitOption8 = page.getByRole('radio', { name: /8\/4/ })
      const splitOption6 = page.getByRole('radio', { name: /6\/6/ })
      const fullWidthLabel = page.getByText(/Full width/)
      const splitLabel8 = page.getByText('8/4 (media/content)', { exact: true })
      const splitLabel6 = page.getByText('6/6 (media/content)', { exact: true })

      await expect(fullWidthLabel).toBeVisible()

      // Conditional layout fields are toggled by display-logic. Their holders
      // carry no test hook of ours; the SilverStripe form prefixes the holder
      // div id with the form name, so we match the field name by id suffix.
      const mediaPositionHolder = page.locator('[id$="_MediaPosition_Holder"]')
      const verticalAlignmentHolder = page.locator('[id$="_VerticalAlignment_Holder"]')
      const gapSizeHolder = page.locator('[id$="_GapSize_Holder"]')

      // Initial state: full width is selected. Media position is offered at every
      // width; alignment and gap only mean something side by side.
      await expect(fullWidthOption).toBeChecked()
      await expect(mediaPositionHolder).toBeVisible()
      await expect(verticalAlignmentHolder).toBeHidden()
      await expect(gapSizeHolder).toBeHidden()

      // Select a column split — the side-by-side fields appear, selected state moves
      await splitLabel8.click()
      await expect(splitOption8).toBeChecked()
      await expect(fullWidthOption).not.toBeChecked()
      await expect(mediaPositionHolder).toBeVisible()
      await expect(verticalAlignmentHolder).toBeVisible()
      await expect(gapSizeHolder).toBeVisible()

      // Switch to a different split — selected state follows
      await splitLabel6.click()
      await expect(splitOption6).toBeChecked()
      await expect(splitOption8).not.toBeChecked()
      // Dependent fields remain visible for any non-zero split
      await expect(mediaPositionHolder).toBeVisible()

      // Switch back to full width — the side-by-side fields hide again
      await fullWidthLabel.click()
      await expect(fullWidthOption).toBeChecked()
      await expect(splitOption6).not.toBeChecked()
      await expect(mediaPositionHolder).toBeVisible()
      await expect(verticalAlignmentHolder).toBeHidden()
      await expect(gapSizeHolder).toBeHidden()
    })

    await test.step('The tile holding keyboard focus shows the focus ring', async () => {
      // The radio itself is invisible, so the ring has to be drawn on the tile
      // (the <label> wrapping it). Arrow keys move focus and selection together.
      const fullWidthOption = page.getByRole('radio', { name: /Full width/ })
      const splitOption4 = page.getByRole('radio', { name: /4\/8/ })
      const tileOf = (radio: typeof splitOption4) => page.locator('label').filter({ has: radio })

      await fullWidthOption.focus()
      await page.keyboard.press('ArrowRight')

      await expect(splitOption4).toBeFocused()
      await expect(splitOption4).toBeChecked()
      await expect(tileOf(splitOption4)).toHaveCSS('outline-style', 'solid')
      await expect(tileOf(splitOption4)).toHaveCSS('outline-width', '2px')
      await expect(tileOf(fullWidthOption)).toHaveCSS('outline-style', 'none')

      await page.keyboard.press('ArrowLeft')
      await expect(fullWidthOption).toBeChecked()
      await expect(tileOf(fullWidthOption)).toHaveCSS('outline-style', 'solid')
    })

    await test.step('Configure layout settings', async () => {
      // Select the 8/4 split for the save+render test (click the visible label;
      // the underlying radio is opacity:0).
      await page.getByText('8/4 (media/content)', { exact: true }).click()
      await expect(page.locator('[id$="_MediaPosition_Holder"]')).toBeVisible()

      await selectChosenValue(page, 'MediaPosition', 'last')
      await selectChosenValue(page, 'VerticalAlignment', 'center')
      await selectChosenValue(page, 'GapSize', '3')

      await page.getByRole('button', { name: /Save/ }).first().click()
      // The save confirmation is the SilverStripe admin's own toast (third-party
      // markup), so assert on the visible "Saved" message rather than its class.
      await expect(page.getByText(/Saved/).first()).toBeVisible({ timeout: 15_000 })
    })

    await test.step('Configure media settings', async () => {
      await page.getByRole('tab', { name: 'Media', exact: true }).click()

      await selectChosenValue(page, 'MediaRatio', '16x9')
      await page.getByLabel('Caption', { exact: true }).fill('Test media caption')

      await page.getByRole('button', { name: /Save/ }).first().click()
      // The save confirmation is the SilverStripe admin's own toast (third-party
      // markup), so assert on the visible "Saved" message rather than its class.
      await expect(page.getByText(/Saved/).first()).toBeVisible({ timeout: 15_000 })
    })

    await test.step('Navigate back and publish page', async () => {
      await page.getByRole('link', { name: 'E2E Media Elements Page', exact: true }).click()
      await expect(page.getByTestId('grid-editor-loading')).toBeHidden({ timeout: 15_000 })

      await page.getByRole('button', { name: /Publish/ }).click()
      await expect(page.getByRole('button', { name: /Published/ })).toBeVisible({
        timeout: 15_000,
      })
    })

    await test.step('Verify frontend rendering with media layout', async () => {
      const liveUrl = '/e2e-media-elements'
      await page.goto(liveUrl)

      // The caption is the figure's only spoken text: the image beside it has an
      // empty alt, which takes it out of the accessibility tree, so it is found
      // through the figure that holds the caption.
      const mediaFigure = page.getByRole('figure').filter({ hasText: 'Test media caption' })
      const img = mediaFigure.locator('img')
      await expect(img).toBeVisible()
      await expect(img).toHaveAttribute('alt', '')

      // Image src is populated (resized/served by SilverStripe)
      const src = await img.getAttribute('src')
      expect(src).toBeTruthy()

      // The side-by-side layout renders the media (with its caption, asserted
      // above) alongside the element body text — assert on the content the
      // visitor reads rather than on the adapter's div structure, which varies
      // per CSS framework.
      await expect(page.getByText('Media element body content', { exact: true })).toBeVisible()

      // The plain text element also renders
      await expect(page.getByText('Text element body content', { exact: true })).toBeVisible()
    })
  })

  test('content editor adds a media block, captions its image and sees it on the live page', async ({
    page,
  }) => {
    const fixture = await loadFixture(page.request, 'MediaBlock.yml')
    await page.goto(`/admin/pages/edit/show/${fixture['Page.e2e_page']}`)
    await expect(page.getByTestId('grid-editor-loading')).toBeHidden({ timeout: 15_000 })

    const elementCards = page.getByTestId('element-card')

    await test.step('Add a Media block to the empty column from the type picker', async () => {
      await expect(elementCards).toHaveCount(1)

      await page
        .getByTestId('column-block')
        .filter({ hasText: 'Empty Column' })
        .getByTestId('add-content-button')
        .click()

      const picker = page.getByRole('dialog')
      await picker
        .getByTestId('element-type-option')
        .filter({ has: page.getByText('Media', { exact: true }) })
        .click()
      await expect(picker).toBeHidden()

      await expect(page.getByTestId('grid-editor-loading')).toBeHidden({ timeout: 15_000 })
      await expect(elementCards).toHaveCount(2)
    })

    await test.step('Open the media block: media fields only, no side-by-side layout', async () => {
      await elementCards.filter({ hasText: 'Hero Image' }).click()
      await expect(page).toHaveURL(
        /\/admin\/pages\/edit\/EditForm\/\d+\/field\/GridEditor\/item\/\d+\/edit/,
      )
      await page.getByRole('textbox', { name: 'Title', exact: true }).waitFor({ timeout: 15_000 })

      await expect(page.getByRole('tab', { name: 'Layout', exact: true })).toHaveCount(0)

      await page.getByRole('tab', { name: 'Media', exact: true }).click()
      const mediaPanel = page.getByRole('tabpanel', { name: 'Media' })
      // UploadField's Remove control appears as soon as a file is attached (see
      // the side-by-side journey above for why this is the stable signal).
      await expect(mediaPanel.getByRole('button', { name: 'Remove', exact: true })).toBeVisible({
        timeout: 15_000,
      })
    })

    await test.step('Caption the image and save', async () => {
      await page.getByLabel('Caption', { exact: true }).fill('Harbour at dusk')

      await page.getByRole('button', { name: /Save/ }).first().click()
      await expect(page.getByText(/Saved/).first()).toBeVisible({ timeout: 15_000 })
    })

    await test.step('Navigate back and publish the page', async () => {
      await page.getByRole('link', { name: 'E2E Media Block Page', exact: true }).click()
      await expect(page.getByTestId('grid-editor-loading')).toBeHidden({ timeout: 15_000 })

      await page.getByRole('button', { name: /Publish/ }).click()
      await expect(page.getByRole('button', { name: /Published/ })).toBeVisible({
        timeout: 15_000,
      })
    })

    await test.step('The live page shows the captioned image', async () => {
      await page.goto('/e2e-media-block')

      // Captioned, so the image has an empty alt and is found through its figure.
      const figure = page.getByRole('figure').filter({ hasText: 'Harbour at dusk' })
      await expect(figure.locator('img')).toBeVisible()
      await expect(figure.locator('img')).toHaveAttribute('alt', '')
    })
  })

  test('content editor puts the image below the text at full width and visitors get a size that fits their screen', async ({
    page,
  }) => {
    const fixture = await loadFixture(page.request, 'MediaElements.yml')
    await page.goto(`/admin/pages/edit/show/${fixture['Page.e2e_page']}`)
    await expect(page.getByTestId('grid-editor-loading')).toBeHidden({ timeout: 15_000 })

    await test.step('Choose "After content" while the block stays full width', async () => {
      await page.getByTestId('element-card').filter({ hasText: 'Media Element' }).click()
      await page.getByRole('textbox', { name: 'Title', exact: true }).waitFor({ timeout: 15_000 })
      await page.getByRole('tab', { name: 'Layout', exact: true }).click()

      await expect(page.getByRole('radio', { name: /Full width/ })).toBeChecked()
      await selectChosenValue(page, 'MediaPosition', 'last')

      await page.getByRole('button', { name: /Save/ }).first().click()
      await expect(page.getByText(/Saved/).first()).toBeVisible({ timeout: 15_000 })
    })

    await test.step('Publish the page', async () => {
      await page.getByRole('link', { name: 'E2E Media Elements Page', exact: true }).click()
      await expect(page.getByTestId('grid-editor-loading')).toBeHidden({ timeout: 15_000 })

      await page.getByRole('button', { name: /Publish/ }).click()
      await expect(page.getByRole('button', { name: /Published/ })).toBeVisible({
        timeout: 15_000,
      })
    })

    // Without a caption the image is described by its own title.
    const img = page.getByRole('img', { name: 'Harbour photo', exact: true })

    await test.step('The live page shows the image below the text', async () => {
      await page.goto('/e2e-media-elements')

      const text = page.getByText('Media element body content', { exact: true })
      await expect(img).toBeVisible()
      const textBox = await text.boundingBox()
      const imgBox = await img.boundingBox()
      expect(textBox).not.toBeNull()
      expect(imgBox).not.toBeNull()
      expect(imgBox?.y ?? 0).toBeGreaterThanOrEqual((textBox?.y ?? 0) + (textBox?.height ?? 0))
    })

    const loadedWidth = async () => {
      await img.scrollIntoViewIfNeeded()
      await expect
        .poll(() => img.evaluate((el: HTMLImageElement) => el.complete && el.naturalWidth > 0))
        .toBe(true)
      return img.evaluate((el: HTMLImageElement) => el.naturalWidth)
    }

    await test.step('A phone downloads a smaller version than a desktop', async () => {
      await page.setViewportSize({ width: 400, height: 900 })
      await page.goto('/e2e-media-elements')
      const phoneWidth = await loadedWidth()

      await page.setViewportSize({ width: 1600, height: 900 })
      await page.goto('/e2e-media-elements')
      const desktopWidth = await loadedWidth()

      expect(phoneWidth).toBeLessThan(desktopWidth)
      // No version is wider than the 3200px upload.
      expect(desktopWidth).toBeLessThanOrEqual(3200)
    })
  })

  test('a visitor sees a video left on Auto as wide as its block, in widescreen', async ({
    page,
  }) => {
    await loadFixture(page.request, 'MediaVideo.yml')

    const player = page.getByTitle('Launch film', { exact: true })
    const block = page.getByRole('figure').filter({ has: player })

    await test.step('Open the live page with the video block', async () => {
      await page.goto('/e2e-media-video')
      await expect(player).toBeVisible()
    })

    await test.step('The player is as wide as its block', async () => {
      const blockBox = await block.boundingBox()
      const playerBox = await player.boundingBox()
      expect(blockBox).not.toBeNull()
      expect(playerBox).not.toBeNull()
      expect(Math.abs((playerBox?.width ?? 0) - (blockBox?.width ?? 0))).toBeLessThanOrEqual(1)
    })

    await test.step('The player is 16:9', async () => {
      const playerBox = await player.boundingBox()
      const width = playerBox?.width ?? 0
      expect(width).toBeGreaterThan(300)
      expect(Math.abs((playerBox?.height ?? 0) - (width * 9) / 16)).toBeLessThanOrEqual(2)
    })
  })
})
