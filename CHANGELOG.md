# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Upgrading

1. **Clear the block-output cache if you cache grid output** (`keys-for-cache`) — the media markup changes (sizes, alt text, figure around a video), while cache keys follow content, not code, so cached blocks keep the old markup until the cache is cleared.
2. **Check full-width blocks that hold "After content"** — "Media position" now applies at full width too (see Changed). A block at "Full width (no side-by-side)" whose position was set to "After content" earlier, under a side-by-side split, or by the SS5→SS6 migration (`FieldMapper` maps the legacy order whatever the split) now shows its media below the text. How many such blocks a site has is unknown; set them back to "Before content" where the media belongs above.
3. **Update theme copies of `MediaBlock.ss`** — a theme that overrides `WeDevelop/Grid/Includes/MediaBlock.ss` gets none of the image and video changes below until it is updated. `$MediaImageSourceURL` keeps working (now the 1× version, never an enlarged file); the new values are listed in [Responsive images](docs/usage/templates.md#responsive-images-mediaextension).
4. **Tailwind sites that safelist the grid's classes must add `*:w-full` and `*:h-full`** — the Tailwind preset's ratio classes now carry them (see Changed), and a build that safelists grid utilities rather than scanning the rendered markup (`@source inline("*:w-full")`, `@source inline("*:h-full")`) has no rules for them otherwise. Without them a video in a ratio box, which now includes every video on Auto, renders at the iframe's own 300×150 inside a full-width box.

### Changed

- **A block's image comes in sizes that fit the screen, never enlarged** — an image of a block carrying `MediaExtension` or `BlockMediaExtension` is offered at half, once and twice its layout width through `srcset` and `sizes`, so a phone downloads a smaller file and a high-resolution screen a sharper one. Only the non-enlarging `ScaleMaxWidth` and `FillMax` are used: an upload smaller than its space is sent at its own size, and `width`/`height` are those of the served file. Up to three versions per image are generated on its first view after the update, where there was one.
- **Images crop around the editor's focus point with `jonom/focuspoint`** — on a site that has the package installed (optional, now in `suggest`), an image with a fixed ratio is cropped with `FocusFillMax`. Without it, crops stay centred.
- **A caption is read once** — beside a caption, the image's `alt` is empty; without one, the `alt` is the image file's title instead of the block's title. A video's caption is now the `figcaption` of a `figure`, and its player (and overlay image) is named by the video's own name, else the block title.
- **A video on Auto fills its block in 16:9** — the player is boxed in the adapter's 16:9 class instead of rendering as a bare iframe. The Tailwind preset's `aspect_ratio_classes` gain `*:w-full *:h-full` so the player fills the box; a project overriding them needs the same. Sites that styled the bare player themselves get the box around it.
- **"Media position" is offered at full width** — "Vertical alignment" and "Gap size" stay side-by-side only. At full width, "Before content" (and an unset value) renders exactly as before, "After content" renders the text first, and "After content on desktop" stacks media and text with the adapter's order classes.

### Removed

- **BREAKING (custom API consumers): `PATCH /admin/grid/api/setPublished` is gone** — the route published or unpublished a single element on a page on its own. The editor has no such action: a page's blocks are published by publishing the page, and the client code that once called the route was removed as unused. A request to it now returns 404. Tooling built on it should publish the page instead (`$page->publishRecursive()`). The block library's `PATCH /admin/grid-shared-blocks/api/setPublished` is unaffected. This supersedes the 6.0.0-beta.1 note that `api/publish` and `api/unpublish` collapsed into `api/setPublished`.

### Fixed

- **A userforms form page lists its submissions again** — since 6.0.0-beta.6 the Submissions tab of every `UserDefinedForm` page showed "No items found" on a site with userforms installed. The submissions were saved all along, and the tab shows them again, older ones included; no task to run. The `HostPage` relation that beta.6 added to `SubmittedForm` is a `SiteTree` relation, and a form page is a `SiteTree`, so the ORM joined the page's `Submissions` on `HostPageID` (only filled for the grid's Form element) instead of the polymorphic `Parent`. The grid now names the join field: `UserDefinedForm.has_many.Submissions` is `SubmittedForm.Parent`. A project that set this itself as a workaround can drop it.

### Dependencies

- `wedevelopnl/silverstripe-e2e` 0.2.1 → 0.3.0 (all three pins), which brings `wedevelopnl/silverstripe-fixtures` 0.1.2 into the dev harness

### Developer Experience

- **E2E and PHPUnit test data load in bulk** (contributors only) — silverstripe-e2e 0.3.0 loads fixtures through `wedevelopnl/silverstripe-fixtures`, which inserts each table's rows at once without `write()` and clears by a ledger of what it loaded plus `FixtureLoader.reset_classes` (`Page`, `GridElement`, `SharedBlock`, in `_config/dev.yml`). All E2E fixtures are rewritten for it: every page states its `Sort`, every record that must be live carries `'@published': true` (publishing no longer cascades), modified records use `@draft`, the media fixtures declare their image as `Folder` + `Image` records, and the named-fixture registry and post-actions in `_config/dev.yml` are gone. Specs load a file by name (`loadFixture(request, 'ElementTree.yml')`), get flat `Class.identifier → id` ids back and build front-end addresses from the stated `URLSegment`. `task seed-fixture` takes a file name: `FIXTURE=ComplexPage.yml`. The PHPUnit suites load their `$fixture_file` YAML through the same loader's `FixtureTestState`, switched on by the harness-only `.docker/app/_config/fixtures.yml`. After pulling: run `composer update wedevelopnl/silverstripe-e2e --with-dependencies` on the host (its lock is not committed, so `composer install` keeps 0.2.1, and the Playwright client is imported from the host vendor), then rebuild and recreate the containers (`task build`, then `docker compose -f .docker/compose.yml --profile modules up -d --force-recreate --wait app app-modules`). See [E2E fixture protocol](docs/testing/e2e-fixtures.md).
- **The optional-modules testbed installs `jonom/focuspoint`** (contributors only) — a new `focuspoint` PHPUnit suite, run by `task test-modules`, tests focus-point crops there. Rebuild the containers after pulling (`task build`, then recreate them as above), since `phpunit.xml.dist`, the modules lock and the Tailwind testbed stylesheet are baked into the images.

## [6.0.0-beta.6] - 2026-11-10

The headline is the **SS5→SS6 migration**: it now reads a SilverStripe 5 site's elements where elemental 5.x stores them, converts every language of a Fluent site from its own content area, gives each legacy block its own Column, and carries a project's row settings and the items its blocks own across — behind two explicit acknowledgements that replace `--force`. Alongside it come a Form element for `silverstripe/userforms`, cache keys through `keys-for-cache`, and shared block deletes that act in every language.

### Upgrading

1. **`sake db:build --flush`** — a new `WeDevelop_Grid_MigratedFirstCopy` table (the migration's record of each legacy block's first copy, see Added) and a `WeDevelop_Grid_UserFormElement` table for the Form element — empty on sites without userforms; with userforms installed its submissions also gain a `HostPage` relation.
2. **`sake tasks:repair-shared-block-placements --dry-run`, then without `--dry-run`** — only on a site that deleted shared blocks with 6.0.0-beta.4 or beta.5 and runs Fluent. Those releases left placements of a deleted block in every language but the one the editor had selected. The task removes every placement whose block no longer exists, on draft, live and history and in every language, and lists each page (with its language) for an editor to check; visitors see the same as before, because such a placement rendered nothing. It cannot restore content an earlier "keep a copy" delete lost — nothing records which action was chosen — so the block's leftover content rows are kept and the listed pages are where an editor rebuilds it. The removal cannot be undone except from a database backup. It is idempotent, exits non-zero when a placement row has no element row (listed for manual review), and its SQL is MySQL syntax.
3. **Clear the partial cache if you cache grid output** (`keys-for-cache`) — the offset fix changes the classes of affected columns, while cache keys follow content, not code, so cached sections keep the old classes until the cache is cleared.

Five further changes need attention only if they apply to you; each is described below:

- **Scripts that run the migration tasks with `--force`** must pass `--confirm-source-up-to-date` and `--confirm-backup` instead (Changed).
- **Projects that extend `AbstractMigrationTask` and override `performMigration()`** must accept the new `DroppedMediaCollector` argument and return `MigrationSummary` objects instead of an `int` (Fixed).
- **Projects on the Bulma preset** must carry the adapter themselves (Removed).
- **Projects that call `MediaField::saveEmbed()` themselves, or pin `wedevelopnl/silverstripe-media-field` to an RC**, must move to 6.0.0 (Dependencies).
- **E2E suites selecting picker entries by `element-type-tile`** need `element-type-option`, and translation overrides of the removed picker keys are dropped (Changed).

### Added

- **Grid elements get cache keys when `silverstripe-terraformers/keys-for-cache` (^3.0) is installed.** Every element exposes a `$CacheKey` that changes whenever anything below it changes, so `<% loop $GridZone('main') %><% cached $CacheKey %>$Me<% end_cached %><% end_loop %>` serves each section from the cache until an editor changes it. Publishing a change inside a shared block gives every placement of it a new key. Draft edits leave the live key alone until they are published. To follow placements, `SharedBlock` gains a `References` has_many on those sites only, with no database column and no CMS field. Images replaced directly in the file library do not change a key, and sections holding a Form element should not be cached. See [Caching (keys-for-cache)](docs/usage/keys-for-cache.md).

- **The SS5→SS6 migration can carry a project's own row settings onto Rows and Sections** — a site that added fields to its legacy `ElementRow` (a background colour, a row image, a "card row" switch) had no way to bring them across. Four extension hooks now mirror the block hooks: `updateRowFieldMapping` and `updateSectionFieldMapping` on `DraftHierarchyWriter` set the draft values, `updateLiveRowFieldMapping` and `updateLiveSectionFieldMapping` on `LivePublisher` reconcile the published ones. Each receives the legacy row with every column of that stage's `Element` + `ElementRow` record in `extraData`; under `--strategy=single-section` the page's Section gets the first explicit row. No hook fires for content before a page's first row, nor for a project strategy that builds `MigrationRow` / `MigrationSection` without the new optional `legacyRow` argument. Register the mapping before the first run: pages that already have Sections are skipped. See [hooks 6–9](docs/migration.md#6-mapping-your-own-row-settings-onto-rows).

- **`GridElement::getDefaultTitle()`** — the `"{type} {count}"` default that an untitled write persists, previously computed inline by `ensureDefaultTitle()`, is now a public method on the model. The count is of the same-type siblings that exist when it is called, so it names the element's position only until a later sibling is written; the migration's live pass uses it to title a Row whose published legacy row had no title.

- **A Form element, available automatically when `silverstripe/userforms` (^7.1) is installed.** The block is the form: its fields, recipients and submissions belong to it, so a shared block is how one form is reused across pages. After submitting, visitors see the page they submitted from again, under the form's own `finished` URL, with the on-complete message in place of the form, or are sent to a chosen page. Each submission records the page it came from, shown in the Submissions list and available to recipient emails as `$SubmittedForm.HostPage`. Sites without userforms see no element and no route, but `db:build` creates an empty `WeDevelop_Grid_UserFormElement` table for an inert stand-in class, until the framework stops instantiating classes it cannot load ([silverstripe/silverstripe-framework#12030](https://github.com/silverstripe/silverstripe-framework/issues/12030)). See [Forms (userforms)](docs/usage/userforms.md).

- **The SS5→SS6 migration lets a block re-attach the items it owns** — a legacy slider's slides, a gallery's images or a card block's cards point at the legacy block's ID, and the migrated block has a new one. Right after each new element is written to a stage, the migration now calls `onAfterMigrate(LegacyElement $legacy, MigratedElementContext $context)` on that element (implement it on the block class or an Extension of it): once on draft and once on live, inside the page's transaction, so a throwing hook rolls the page back. The context names the stage, page, legacy area, locale, the other pages sharing that area, and `firstCopy` — the element an earlier page or locale pass wrote for the same legacy block, in this run or an earlier one, kept in the new `WeDevelop_Grid_MigratedFirstCopy` table. Two things support it. A run that writes first raises `GridElement`'s numbering above the highest legacy element ID in `Element`, `Element_Live` and `Element_Versions`, so a new ID never equals a legacy one; it stops before the first page, changing nothing, when one of those tables is missing (MySQL only). And a run that meets legacy content areas used by several pages lists them under `Shared content areas:`, each with its pages, and logs a warning per area; every page gets its own copy of the blocks. See [hook 10](docs/migration.md#10-re-attaching-items-a-block-owns).

- **`RepairSharedBlockPlacementsTask`** (`sake tasks:repair-shared-block-placements`) — the one-time repair described under Upgrading, in `src/Task/OneTime/Beta6/`.

### Changed

- **The SS5→SS6 migration skips pages whose current type no longer carries their content blocks, and lists them** — converting a page to another type in the CMS leaves the old type's link to its content blocks behind, and `migrate-grid` and `migrate-grid-with-fluent` gave every such page a grid under its new type. A page now gets a grid only when its current (draft) type is the type whose table holds the link, or a subclass of it. `RedirectorPage` and `VirtualPage` are never migrated, nor any type built on them; a site adds its own types through `LegacyPageDiscovery.excluded_page_classes`. Both runs, dry run included, end with a `Skipped pages:` list naming each page's ID, title, current type and reason, once per run on Fluent sites, and only when no locale gives it a grid; skipping does not fail the run. A site where no page changed type migrates the same pages as before and prints no list. See [What Gets Migrated](docs/migration.md#what-gets-migrated).

- **BREAKING: the migration tasks ask for two acknowledgements, and `--force` is gone** — `migrate-grid` and `migrate-grid-with-fluent` only support a source site on SilverStripe 5.4.x with `dnadesign/silverstripe-elemental` 5.4.x (plus `wedevelopnl/silverstripe-elemental-grid` 5.1.5 on ElementalGrid sites), and write irreversibly. Every run now opens with a banner saying so, and a destructive run asks two `[y/N]` questions — source up to date, backup taken — instead of one generic "Continue?". `--force` skipped that question wholesale, so a command copied into a script bypassed every check unread; it is replaced by `--confirm-source-up-to-date` and `--confirm-backup`, each answering one question. Non-interactive runs need both: replace `--force` with the two flags. `--dry-run` still asks nothing.

- **Migrated Rows and Sections take their live values on live** — `migrate-grid` and `migrate-grid-with-fluent` published each Row and Section as a copy of its draft record, so a row renamed or restyled on draft after the last publish went live with its draft title and classes. A Row's `Title` and `ExtraClass` and a Section's `ExtraClass` now carry the published legacy row's values on live; a row published without a title gets the `Row N` default for its position, even when its draft was titled. A row the live area does not have keeps its draft values, as before. Nothing else changes for a site that registers no row or section mapping.

- **The SS5→SS6 migration gives every legacy block its own Column** — `migrate-grid` and `migrate-grid-with-fluent` used to combine consecutive blocks with identical grid settings into one Column, which stacks its blocks: three one-third team cards side by side came out stacked in a single one-third column. Each block now becomes its own Column with its own width, offset and order, full-width blocks included, so rows keep their side-by-side layout and wrap where the widths exceed the grid. Pages migrated before this release are left untouched: the migration runs once per page (it skips pages that already have Sections), so a staging site migrated with an earlier release and production migrated with this one will differ. Project migration hooks (`updateElementFieldMapping`, `updateLiveElementFieldMapping`, …) and templates that assumed several blocks can share a Column should be checked. On Tailwind targets an offset Column that follows another Column now drops to a new line more often, because legacy offsets are copied as absolute column starts — see [One Column per Block](docs/migration.md#one-column-per-block).

- **The content column width picker lists its splits from the narrowest media column to the widest** — `4/8`, `5/7`, `6/6`, `7/5`, `8/4` after *Full width* — so the options read in the same direction as their media-first labels and diagrams. Only the order changes: each option keeps its stored `ContentColumns` value, so existing blocks render and show as selected exactly as before.

- **The content type picker is a searchable list** — the search field has focus on open and narrows the list to types whose name or description contains the text; `↑` `↓` move through the matches and `Enter` adds one. Types are sorted by name instead of arriving in class discovery order. The *Shared block* tile became a **Place shared block…** button in the footer, and the shared block chooser it opens has a **Back** button that returns to the picker. Translation keys: new `ElementTypePicker.LIST_LABEL`, `NO_MATCH`, `PLACE_SHARED_BLOCK`, `SEARCH_LABEL`, `SEARCH_PLACEHOLDER` and `SharedBlockPickerDialog.BACK_BUTTON`; `ElementTypePicker.SHARED_BLOCK` and `SHARED_BLOCK_DESCRIPTION` are gone. E2E suites that select picker entries by `element-type-tile` need `element-type-option`.

- **Elements inside a shared block are now viewable by anyone who may view a page that places the block.** Previously `canView()` on such an element followed the block record, which requires CMS access, so an anonymous visitor could not view content they were already seeing on the page. The block record itself is unchanged. Projects relying on `canView()` to hide placed block content from visitors should veto it with an `updateCanView` extension instead.

### Removed

- **The Bulma preset is gone; Bootstrap and Tailwind are the bundled presets** — `BulmaAdapter` only served legacy sites, which need a new theme for their SilverStripe 6 upgrade anyway. `SS_GRID_ADAPTER=bulma` now throws at container boot like any other unknown value. A site that still needs Bulma copies the 6.0.0-beta.5 `BulmaAdapter` into its own code and sets `SS_GRID_ADAPTER` to that class's FQCN. The generic adapter options it relied on — `hide_class_overrides`, an empty `responsive_restore_format` for viewport-scoped hides, `base_column_class`, multi-class base formats — stay available to custom adapters.

### Fixed

- **On a field-localised Fluent site each locale's Sections get that locale's section classes** — `migrate-grid-with-fluent` read `ElementRow.CustomSectionClass` from the base record only, so every locale's Section carried the default locale's classes, on draft and live. The task now overlays `ElementRow_Localised` onto the row record the way it already overlaid `Element_Localised`, so a project's own translated `ElementRow` columns also reach the row and section hooks in each locale.
- **The SS5→SS6 migration no longer fails every page with text blocks on a site without the media feature** — `migrate-grid` and `migrate-grid-with-fluent` wrote the live copy of each text block together with all media fields, so on a site that never applied `BlockMediaExtension` to `ContentElement` the statement hit columns that do not exist and the page was rolled back; a project subclass of `ContentElement` carrying the media fields failed the same way. Media fields are now written to whichever table holds them, and those no table holds are skipped, so text blocks keep their HTML on draft and live. The run ends with one warning counting the text blocks whose media settings were not carried over and naming the legacy columns (also logged at warning level); those values stay in the legacy `ElementContent` tables. Switching the media feature on after migrating does not backfill them, because a re-run skips pages that already have Sections — see [Before You Begin](docs/migration.md#before-you-begin). Projects that extend `AbstractMigrationTask` and override `performMigration()` must accept the new `DroppedMediaCollector` argument and return one `MigrationSummary` per pass, keyed by locale code (`''` without Fluent), instead of the failed-page count.
- **The SS5→SS6 migration reads a SilverStripe 5 site's elements where elemental 5.x stores them** — `migrate-grid` and `migrate-grid-with-fluent` looked for the legacy elements in a `BaseElement` table, which such a site does not have: `dnadesign/silverstripe-elemental` 5.x stores them in `Element` / `Element_Live`, with `Element_Localised` and `Element.LocaleID` for Fluent. Both tasks now read those tables and nothing else; a hand-added `BaseElement` copy or view is ignored and can be dropped. That workaround also hid translations: with a `BaseElement` view and no `BaseElement_Localised` table, the Fluent task detected no localised content and migrated the default locale only, so a Fluent site migrated that way should have its translations checked. A database without `Element` or `Element_Live` is now refused before the confirmation prompts, naming the missing tables, with nothing changed. Every run ends with a summary line (`Migrated 3 page(s) and 14 content block(s); 0 page(s) skipped as already migrated, 0 failed.`, `Would migrate …` on a dry run, one line per locale on the Fluent task), which replaces the failure-only `N page(s) failed to migrate` message.
- **A Fluent site that stored its content area per language is migrated in every language** — when a page type's `<Table>_Localised` table carries the `ElementalAreaID` column, each language has its own area, but `migrate-grid-with-fluent` treated such a site as single-language: only the default language got a grid, filled from whichever language's area was saved last. Each language is now converted from its own area, draft from `<Table>_Localised` and live from `<Table>_Localised_Live`. A language with no row of its own for a page gets an independent copy of the blocks of the first language in its Fluent fallback chain that has one; a translation that was never published gets no live blocks. Page types sharing one area across languages behave as before, and a site may mix both. The task refuses to start, dry run included, while `dev/build` has either per-language table set aside as `_obsolete_*`, naming the tables to rename back. A site already converted by an earlier release is not repaired by a re-run, because pages that have Sections are skipped: delete the Section tree in the affected languages first — see [Multi-locale (Fluent) sites](docs/migration.md#multi-locale-fluent-sites).
- **Dialogs taller than the window could not scroll** — the dialog clipped its body instead of letting it scroll, so on a project with more than about ten content types the ones below the fold could not be reached by mouse or keyboard. The body now scrolls between a fixed header and footer, in every dialog.
- **The toolbar's Grid menu drew every column flush left** — it passed only a column's default width to the template, so an offset column (an 8/12 intro offset by 2, say) sat on the first track, and a column hidden at the default viewport looked like any other. Columns now sit on their row's tracks at their width and offset, wrapping with their offset as on the front end; each row draws its tracks as faint stripes so skipped and unused tracks read as such, and a hidden column is drawn dashed and faded and marked `hidden`. The menu also names each row (with its edit link, previously dropped), heads each column with its span (`8/12`) so its title no longer reads as its first element, and tags shared-block placements. New translation keys: `GridMenu.HIDDEN`, `GridMenu.SHARED`, `GridMenu.SPAN`.
- **Deleting a shared block on a multilingual site keeps or removes it in every language** — both delete actions acted only in the language the editor had selected. With "Delete and keep a copy on each page", the pages of every other language lost the block's content, live included; with either action those languages kept placements of the deleted block, which render nothing and break the page editor there (invisible at page level, an error inside a row). The block record is shared by every language, so both actions now visit each one: "keep a copy" gives each page in each language a copy of that language's own content, published where that language's placement was, and "remove" leaves no placement and no block content behind in any language. A language that places the block without content just loses those placements, which showed nothing anyway. The delete buttons' page count and the **Usage** tab now count pages in every language, a page placed in several languages once. Each consuming page gets its new draft version from `SharedBlockService::delete()` itself, in every language it is translated into (a language it was placed in without being translated stays untranslated, rather than taking another language's grid), in the same transaction as the delete, so a failure anywhere changes nothing and every caller of the service gets them, not only the CMS form. On a site that restricts editors to certain languages, deleting a block placed in, or translated into, a language the editor may not edit needs Fluent's `Fluent_Actions_MultiLocale` permission; otherwise nothing changes and the form names those languages (new translation key `SharedBlockService.LOCALE_PERMISSION`). "Keep a copy" no longer adds an empty Row or Column to a copied Section or Row the block held empty, and a placement still published after its page's draft dropped it no longer vanishes from the live page at once: visitors see a copy until the page is next published. See Upgrading for placements an earlier release left behind.
- **`SharedBlock::isReferenced()` sees placements in every language** — it looked only in the language active when called, so on a multilingual site a block placed only in another language read as unused.
- **Unpublishing a shared block keeps its placements** — unpublishing deleted every placement of the block from its pages, draft and live, so publishing the block again brought it back on no page. The placements now stay: the pages show nothing of the block while it is unpublished, and show it again once it is republished.
- **The shared block library no longer offers "Import CSV"** — the stock ModelAdmin import could create blocks with no content, and its "Replace data" option deleted every block in the library without asking what happens to the pages placing them, past the language permission check above and without new page drafts. Blocks are created with the library's own add control and deleted from the block's edit form.
- **A column keeps its offset across a hidden screen size** — a column's offset was compared with the previous screen size even when that one was hidden, which emits no offset. A column half wide, indented by 2 and hidden on small screens therefore lost its indent on the published page from the next screen size up, although the editor showed it; and an indent before a hidden screen size carried on past it where the editor showed none. The offset is now compared with the last visible screen size, on both presets and with either override strategy. This changes the classes on published pages that had such a column: they now match the editor.
- **Back in "Duplicate to…" works when the target page has a single page area** — that page skips "Select zone", so Back from "Select container" landed on the skipped step and was sent straight forward again. Back now returns to "Select target page" and forgets the area it picked, as it already did from the confirmation step.
- **The "Content column width" tiles show keyboard focus** — on a text block's Layout tab the tile holding keyboard focus now shows the editor's focus ring. A new utility, `ssgrid-focus-ring-within`, draws that ring on a wrapper whose own control is visually hidden.
- **The documentation and the assistant instructions describe the module as it is** — the architecture guides, usage guides, migration guide, README, contributing guide, the `silvana` agent, the `dnd-guide`, `e2e-test-reference` and `grid-adapter-scaffold` skills and the hookify rules no longer name removed classes, YAML keys, endpoints or rules (Zone on Section, CSRF in `init()`, ownership through a Section `has_many`, `override_strategy`, placement rules judged by `$element::class`, among others). The contributing checklist now asks for those files to change with the model, routes or validation.

### Dependencies

- **`wedevelopnl/silverstripe-media-field` is required at its stable release** — `^6.0.0-rc3` → `^6.0`, now that 6.0.0 is tagged. 6.0.0 removed `MediaField::saveEmbed()`, so the grid resolves a video's details through the module's `VideoEmbedResolver`, and an RC no longer satisfies the constraint. A video URL the resolver refuses (internal network, missing scheme) or cannot reach still saves without embed details, as before.
- `silverstripe/userforms` and `silverstripe-terraformers/keys-for-cache` added to `suggest` (see Added); `silverstripe/userforms` `^7.1` and `silverstripe-terraformers/keys-for-cache` `^3.0` added to the optional-modules container manifest, and `wedevelopnl/silverstripe-admintoolbar` `^6.0` moved there from the base one (see Developer Experience)
- Container QA pins: PHPStan 2.3.0 → 2.3.5, PHPUnit 12.5.38 → 12.5.43, `infection/infection` 0.35.6 → 0.35.10, `tomasvotruba/class-leak` 2.3.0 → 2.3.6, `tomasvotruba/type-coverage` 2.5.0 → 2.5.1, `wernerkrauss/silverstripe-rector` 1.3.0 → 1.4.0, and new `brianium/paratest` 7.20.0 (held there: later releases require PHP >= 8.4). The relocks carry Rector 2.7.0 → 2.8.4, `silverstripe/framework` 6.2.11 → 6.3.4, `silverstripe/cms` 6.2.5 → 6.3.1 and `silverstripe/admin` 3.2.5 → 3.3.0
- `@dnd-kit/core` 6.3.0 → 6.3.1, `@dnd-kit/utilities` 3.2.0 → 3.2.2, `@tanstack/react-query` 5.104.1 → 5.107.1
- Vitest / `@vitest/coverage-v8` 5.0.3 → 5.1.0, Vite 8.3.3 → 8.3.7, `@vitejs/plugin-react` 6.1.2 → 6.3.0, Stryker (`core`, `typescript-checker`, `vitest-runner`) 10.0.0 → 10.1.1
- `@biomejs/biome` 2.5.15 → 2.6.6, `@playwright/test` 1.63.0 → 1.65.0, `@testing-library/user-event` 14.6.7 → 14.6.9, `@types/node` 26.6.4 → 26.6.6, `@types/react` 18.3.0 → 18.3.31, `@types/react-dom` 18.3.0 → 18.3.7, `js-yaml` 5.4.3 → 5.5.0, `jsdom` 30.1.2 → 31.0.0, `tailwindcss` / `@tailwindcss/cli` 4.3.3 → 4.3.5
- GitHub Actions: `docker/login-action` 4.6.0 → 4.8.0, `dorny/test-reporter` 3.0.0 → 3.2.0, `shivammathur/setup-php` 2.37.2 → 2.40.0

### Developer Experience

- **The optional-modules container is now a browsable testbed** (contributors only) — `task up-modules` starts it next to the base testbed and prints its URL, so an integration (Fluent, userforms) can be tried by hand in the CMS, not only through its tests. It serves on `MODULES_WEB_PORT` (`18000` + the worktree's port offset), with its own database `silverstripe_modules` and admin `admin`/`admin`; `task dev-build-modules`, `flush-modules` and `seed-fixture-modules` are its counterparts of the base helpers. An existing `.docker/.env` is regenerated with the new port on the next `task` run, keeping its `SS_GRID_ADAPTER`.
- **E2E runs against the optional-modules testbed too** (contributors only) — specs under `tests/E2E/modules/` run through `playwright.modules.config.ts` (`task test-e2e-modules`, `npm run test:e2e:modules`) and as one extra chromium leg of the CI E2E matrix. The first covers the Form element: a visitor corrects a missing required field and reads the on-complete message on the page.
- **The base test container no longer installs the admin toolbar** (contributors only) — it moved to the optional-modules container with the other optional integrations, so every base-testbed job (the PHP suites, E2E, PHPStan, class-leak) now runs without it, instead of one smoke check. The toolbar's PHP tests are the `admintoolbar` testsuite and its E2E spec runs in `tests/E2E/modules/`; PHPStan reads the toolbar API from `phpstan/stubs/AdminToolbar.stub`. `task verify-no-toolbar` is gone. `npm run docs:screenshots` now needs both testbeds up, as the toolbar menu capture runs on the modules one.
- **The E2E granularity hook now runs** (contributors only) — `.claude/hooks/e2e-granularity-check.sh` read a `tool` field Claude Code does not send, so it never got past its first check. It now reads `tool_name`, and its warning on a single-`test()` spec points at the `e2e-test-reference` skill.
- **The pre-push QA gate runs on every push** (contributors only) — `.claude/hooks/qa-gate.sh` only caught a command starting with `git push`, so `cd x && git push` went out unchecked, and both project hooks were not found (exit 127, skipped) once the session had `cd`'d into a subdirectory. The gate now also catches a push after `&&`, `||`, `;`, `|`, `(` or a newline, and `.claude/settings.json` starts both hooks from `$CLAUDE_PROJECT_DIR`.
- **The PHP suites run on parallel workers** (contributors only) — every Task target and the CI PHP jobs run PHPUnit through paratest, one worker per core. `Tests\Support\ReseedParatestWorkers` gives each worker its own random stream, because paratest seeds them identically and SilverStripe names its temporary databases from `time()` + `rand()`. The migration suites create their legacy tables once per class, and the throwaway test database runs without MySQL durability.
- **CI probes mutation testing** (contributors only) — the JavaScript QA job mutates `applyReorder.ts` with Stryker and fails on the break threshold, so a runner that kills nothing no longer goes unnoticed.

## [6.0.0-beta.5] - 2026-10-06

The headline is the **zone invariant**: a grid element's `Zone` must now be set exactly when it sits directly on a page, and existing installs need a one-time repair task before pages with older rows can be published again. Alongside it come a media-only content block and a Grid menu for the front-end admin toolbar.

### Upgrading

Three steps, in order:

1. **`sake db:build --flush`** — `MediaElement` adds a table and `MediaType` becomes a native enum column (see Added and Changed).
2. **`sake tasks:backfill-grid-zone`** — only if upgrading from before `6.0.0-beta.4`, as described under that release. The repair refuses to run while the backfill still has legacy zones to copy, because once a base row holds a zone the backfill no longer restores the legacy one over it.
3. **`sake tasks:repair-grid-zone`** (add `--dry-run` to preview). A grid element's `Zone` must now be non-empty exactly when it sits directly on a page — see Changed. Rows written before the rule can break it either way, and **a page holding such a row cannot be published, duplicated, copied to another locale, reordered next to, or reverted until the repair runs**: each of those re-validates every element it touches and is atomic, so one bad row blocks the whole operation. The task fixes what it can decide on all three stages (draft, `_Live`, `_Versions`): a zone-less root on a page that declares exactly one zone gets that zone, appended after the zone's existing roots; a zoned element anywhere below page level (or rooting a shared block) has its zone cleared. Live rows are fixed in place, never by publishing, so pending draft edits stay unpublished. Everything else — a page with several zones, with no grid area, with `UseGrid = 0`, a page that no longer exists, a parent class that no longer exists — is listed with its page for manual review, and the task then exits non-zero. It is idempotent, and like the backfill its SQL is MySQL syntax.

Four further changes need attention only if they apply to you; each is described under Changed:

- **Code that writes page roots directly** must set a `Zone`, and code writing `''` to `MediaType` to mean "no media" should write `null`.
- **Translation overrides** of the media keys under `BlockMediaExtension` must move to `MediaExtension`, or they silently fall back to the module's strings.
- **Tailwind projects safelisting `aspect-[4/3]`** must safelist `aspect-4/3` instead.
- **Tests asserting on the split option labels** need the new media-first text.

### Added

- **A Grid menu for the front-end admin toolbar.** With [`wedevelopnl/silverstripe-admintoolbar`](https://packagist.org/packages/wedevelopnl/silverstripe-admintoolbar) installed, the toolbar gains a **Grid** menu that maps the current page's grid zone by zone — sections, rows, columns drawn at their default widths, content elements and shared-block placements — with a link to each item's editor; a placement links to its block in the library. Under Fluent it lists the current locale's elements. It shows only on pages that use the grid, leaves out elements the member cannot view, and links only where the member can edit. Its styles ship as `client/dist/styles/admin-toolbar-menu.css`, built on the toolbar's `--ssat-*` custom properties. The toolbar discovers the menu on its own; switch it off with `WeDevelop\Grid\AdminToolbar\GridMenu.enabled: false`. The toolbar is a `suggest`, not a requirement — without it the menu class is skipped and nothing else changes. See [Template integration](docs/usage/templates.md#admin-toolbar-menu).
- **`GridPageExtension::usesGrid()`** — the rule the CMS editor applies to decide whether a page uses the grid (always, unless the page type enables `enable_editor_toggle` and `UseGrid` is off), now public so templates and integrations ask the same question. The Grid menu uses it.

- **`MediaElement`, a media-only content block** (*Media* in the type picker): one image or video with a caption and an aspect ratio. It appears in every project's picker by default and renders through the existing `MediaBlock` include, so a theme overriding that include restyles it too. Its media fields come from the new `MediaExtension`, which any element can apply to get the same fields without the side-by-side layout. `BlockMediaExtension` now extends it and adds only the layout controls, so its owners keep exactly the same columns.
- **`$GridZone('main')` renders the zone on its own.** It returns a `GridZoneList`, which renders each root element through its holder chain, so a page template no longer loops a list whose body is only `$Me`. It is still a list: `<% loop $GridZone('main') %>` works where each root needs its own wrapper, and `<% if $GridZone('sidebar') %>` is false for an empty zone. Existing `<% loop $GridZone('main') %>$Me<% end_loop %>` templates render unchanged and need no update.
- **`RepairGridZoneTask`** (`sake tasks:repair-grid-zone`) — the one-time repair described under Upgrading, in `src/Task/OneTime/Beta5/`. It reads each page's zones through the new `GridZoneResolver` service, which `api/zones` now uses too.

### Changed

- **A grid element's `Zone` must match its position, and a write that breaks this is refused.** `GridElement::validate()` refuses a root (an element directly on a page) without a zone — it used to be stored and then render in no zone at all — and refuses a zone anywhere else, where every zone read skips it. Both messages name the element and are translated (`GridElement.ZONE_MISSING`, `GridElement.ZONE_NOT_ALLOWED`, in `en` and `nl`); the missing-zone message also names the repair task, because a page publish shows it as a form-level error. The rule sits on the model, not in `HierarchyValidationExtension`, so it holds even where a project detaches that extension, and it applies to every stage: an existing bad row blocks the operations listed under Upgrading until `repair-grid-zone` has run. The editor never wrote such rows; code that writes page roots directly must now set a `Zone`.
- **`backfill-grid-zone` no longer copies a legacy zone onto an element that is no longer directly on a page.** A Section converted to a shared block's root since the `6.0.0-beta.4` upgrade, or a placement moved into a Column, has a correctly empty `Zone`; copying the legacy value onto it broke the rule above, and the row counted as pending forever, so `repair-grid-zone` refused to run. Each stage's row is judged by its own current parent.
- **`api/place` refuses a page-root placement without a zone** with a 422 and a translated message (`SharedBlockService.ZONE_REQUIRED`), before anything is written — including the block's localisation into the active locale, which used to happen for a placement that then never landed.
- **`TailwindAdapter` emits `aspect-4/3` for the 4:3 aspect ratio**, in place of the arbitrary-value `aspect-[4/3]`. The preset targets Tailwind v4, whose `aspect-<ratio>` utility produces the same `aspect-ratio: 4/3`. A project that safelists the old class (`@source inline("aspect-[4/3]")`) must safelist `aspect-4/3` instead.
- **`MediaType` is a native DB Enum** (`'image','video'`, `NULL` for no media) instead of a `Varchar(5)`, so the database rejects any other value. `dev/build` alters the column on every class carrying `MediaExtension` or `BlockMediaExtension`. Existing `image`/`video` rows are kept. A row holding anything else already rendered no media, and MySQL stores it as `''`, which still reads as no media. Code that writes `''` to mean "no media" should write `null`. The SS5 migration now maps a legacy `''` to `NULL` and logs any other unrecognised value.
- **The media translation keys moved from `WeDevelop\Grid\Extensions\BlockMediaExtension` to `WeDevelop\Grid\Extensions\MediaExtension`** in `lang/*.yml`: the media tab, caption, aspect ratio and its options, the custom video thumbnail, the video embed tab and its fields, and the `db_Media*`/`db_Video*`/`has_one_*` field labels. The layout keys (`CONTENT_COLUMNS`, `GAP_SIZE`, `MEDIA_POSITION`, `POSITION_*`, `SPLIT_RATIO`, `VERTICAL_ALIGNMENT`, …) stay under `BlockMediaExtension`. A project overriding a moved key under the old namespace silently falls back to the module's string: move those overrides to `MediaExtension`.
- **Split options are labelled media-first** — `8/4 (media/content)` where the label read a bare `4/8`, so the ratio reads in the same order as the option's diagram. The stored value is still the content column width, the option keys are unchanged, and the label is now translatable (`SPLIT_RATIO`, shipped in `en` and `nl`). Projects asserting on the old label text in their own tests need updating.

### Fixed

- **The content column width picker showed the mirror image of the split it produced.** Each option's diagram is a PNG named after what it draws, left to right, and every one puts the media column first — matching `MediaPosition::First`, the default. `ColumnWidthPickerField` built the filename content-first, so picking the option that drew a narrow image beside wide text published a wide image beside narrow text, and the other way round. Only the previews were wrong: `ContentColumns`, the content layout adapter and the rendered page always agreed with each other, so nothing about how a page renders has changed and no stored content is affected.

  The CSS fallback diagram, used for splits that ship no PNG, drew its two bars content-first and is now media-first for the same reason.

  **Pages laid out through the old picker keep their stored value and still render what that value means** — the fix stops the picker misrepresenting the split, it does not reinterpret content. A page whose author picked by the picture rather than the label is laid out the opposite way round from what they intended, and only its author can say which one they wanted; there is no migration that can tell the two apart.

### Security

- **`qs` override raised to `^6.16.0`** — GHSA-x5fp-wj9c-mxmx (array-limit bypass via bracket-key comma parsing) and GHSA-4mjr-xmp4-gh2g (DoS via an attacker-controlled `isBuffer`). Dev-only: it reaches the tree solely through `@stryker-mutator/core` → `typed-rest-client`, which pins `qs` at 6.15.1, so the override is the only lever. Dependabot auto-dismissed both alerts on dev scope. Nothing in the shipped bundle is affected.
- `source-map-js` 1.2.2 via the lock refresh (GHSA-68fv-2mgg-jv7q) — dev-only, through the Tailwind CLI and Vitest coverage tooling.

### Dependencies

- `wedevelopnl/silverstripe-admintoolbar` `^6.0` added to `suggest` (see Added), to `require-dev` and to both container manifests
- `wedevelopnl/silverstripe-e2e` 0.2.0 → 0.2.1 (all three pins)
- Container QA pins: PHPStan 2.2.8 → 2.3.0, PHPUnit 12.5.33 → 12.5.38, `infection/infection` 0.35.0 → 0.35.6, `tomasvotruba/type-coverage` 2.2.1 → 2.5.0 (the 2.2.1 hold is lifted: 2.5.0 installs on PHP 8.3 again), and new `tomasvotruba/class-leak` 2.3.0. The relocks carry Rector 2.6.3 → 2.7.0 and `silverstripe/framework` 6.2.4 → 6.2.11
- `@tanstack/react-query` 5.101.4 → 5.104.1, `valibot` 1.4.2 → 1.5.0
- Vitest / `@vitest/coverage-v8` 4.1.11 → 5.0.3, Vite 8.2.2 → 8.3.3, `vite-plugin-dts` 5.0.3 → 5.1.2, `@vitejs/plugin-react` 6.1.0 → 6.1.2
- `@biomejs/biome` 2.5.10 → 2.5.15, `@playwright/test` 1.62.1 → 1.63.0, `@testing-library/react` 16.3.2 → 16.3.3, `@testing-library/user-event` 14.6.5 → 14.6.7, `@types/node` 26.2.0 → 26.6.4, `js-yaml` 5.3.0 → 5.4.3, `jsdom` 30.0.1 → 30.1.2
- npm `overrides`: `qs` ^6.15.2 → ^6.16.0 (see Security)
- Held back deliberately: React 19 (`silverstripe/admin` 3 still ships React 18), TypeScript 7 (no compiler API, which `vite-plugin-dts` and the Stryker checker need), PHPUnit 13 (requires PHP >= 8.4.1, above the module's floor)

### Developer Experience

- **The Fluent test harness is now the optional-modules harness** (contributors only) — the second app container installs every optional module the grid integrates with, so the next integration joins it instead of adding a third container. `app-fluent` → `app-modules`, profile `fluent` → `modules`, `composer.fluent.{json,lock}` → `composer.modules.{json,lock}`, database `silverstripe_fluent` → `silverstripe_modules`, `task test-fluent` / `ensure-up-fluent` → `task test-modules` / `ensure-up-modules`, and the CI `fluent` variant → `modules`. The `fluent` PHPUnit suite keeps its name. An existing dev volume needs no reset — the database user's grant already covers the new name — but the old container and `vendor-fluent` volume are left behind: remove them with `docker compose -f .docker/compose.yml up -d --remove-orphans` and `docker volume rm <project>_vendor-fluent`.
- **Unreferenced classes fail QA** — `tomasvotruba/class-leak` runs over `src/` in `task qa` and in the CI static-analysis job (`task class-leak`). It parses PHP only, so classes SilverStripe reaches through YAML or manifest discovery are skipped by parent type, and YAML-only Injector bindings by FQCN. Skip types resolve through `is_a()`, so it runs inside the container.
- **CI proves the grid works without the admin toolbar** — the harness now installs the toolbar to test the Grid menu, which would hide an unguarded reference to it from every other job. `task verify-no-toolbar` builds a disposable container without it, runs `dev/build` and requires a grid page to return 200.
- **`task qa` runs `check:icons`** — the icon check already ran in CI and `npm run qa`, but not in the local gate, so `task qa` could pass on a tree CI then failed.
- **`type_coverage.declare` is gone** from the PHPStan config: type-coverage 2.5.0 deprecated it and it had no effect. `declare(strict_types=1)` stays enforced over `src/` by Rector's `DeclareStrictTypesRector`, which the `rector-dry` gate runs.
- **A shared blocks architecture document** — `docs/architecture/shared-blocks.md` covers the block/placement model, its invariants, ownership and publishing, the lifecycle operations, permissions, Fluent and the read-only editor frame. That material previously lived only in the generated agent instructions.

## [6.0.0-beta.4] - 2026-08-24

The headline is **shared blocks**: a library of grid subtrees maintained in one place and placed on any number of pages. Alongside it, `Zone` moves to the `GridElement` base table — a schema change that needs a one-time task run on every existing install.

### Upgrading

Three steps, in order. The first is mandatory for every existing install; skipping it makes the grid disappear from its zones.

1. **`sake db:build`, then `sake tasks:backfill-grid-zone`** (add `--dry-run` to preview). `Zone` moved from the `Section` / `SharedBlockReference` subclass tables to `GridElement`. Moving a `$db` field between classes leaves SilverStripe's schema step with nothing to do about the DATA: `dev/build` adds the new base column EMPTY and leaves the old values behind, so until the task runs every page's zone assignment reads as `''` and **no grid renders in any zone**. The task is idempotent — it only fills base rows whose `Zone` is still empty, so a second run is a no-op and an operator who has already re-zoned a page by hand is not overwritten — and it handles both shapes `dev/build` leaves behind: `Section` was left with no own `$db` fields so its tables were renamed to `_obsolete_…`, while `SharedBlockReference` still declares `BlockID` so its tables survived with `Zone` orphaned on them. All three stages are copied (draft, `_Live`, `_Versions`, the latter joined on `(RecordID, Version)` rather than `ID`).

   The copy is a multi-table `UPDATE … INNER JOIN`, which is MySQL syntax — the only database this module is developed and tested against. On PostgreSQL the equivalent is `UPDATE … FROM`, so a site running one needs the three statements rewritten by hand; the row counts `--dry-run` reports come from a portable `SELECT COUNT` and are correct either way.

2. **Flush the config manifest on deploy** (`?flush=1`, or `sake db:build --flush`). Two shared-block refactors removed a global extension on `GridFieldDetailForm_ItemRequest` and a `$dependencies` entry: a stale manifest still holding the extension fatals on a class that no longer exists, and one still holding the dependency raises a dynamic-property deprecation.

3. **Loop `$GridZone` in page templates, not `$Sections`.** `$Sections` is a Section-only relation and silently omits every shared block placement, so a template still using it renders the page without its placements — with no error. Use `<% loop $GridZone('main') %>$Me<% end_loop %>`, which returns Sections and placements in one `Sort` sequence. The quickstart, the render-chain example and the dev harness page template are updated.

Two further changes need attention only if they apply to you:

- **Editor CSS class names changed** — the stylesheet layer moved from Sass/BEM to plain CSS with flat kebab-case names (`ssgrid-block-part`, no `__`/`--`), and variants moved to `data-`/`aria-` attributes. These names are semi-public for a vendor module: project CSS restyling the editor chrome needs updating.
- **Tailwind projects** — columns now emit the unprefixed width class at the new `base` viewport (`col-span-6` where they emitted `sm:col-span-6`). A build that safelists grid utilities rather than scanning the rendered markup must include the unprefixed forms. See the fix under Fixed; stored content needs no migration.

### Added

- **Shared blocks — a library of grid subtrees, placed on any number of pages** — a `SharedBlock` owns exactly ONE grid subtree through the same polymorphic parent the page hierarchy uses, and a `SharedBlockReference` is the placement standing in for it on a page. A placement holds only placement data (`Parent`, `Sort`, `Zone`) plus a `has_one Block`, so the same block is one record however many pages carry it.

  - **Placement rules judge a reference by its block's ROOT class**, resolved on DRAFT so an unpublished block cannot make page publish fail: a section-rooted block goes at page root, a row-rooted one inside a Section, a column-rooted one inside a Row, a leaf-rooted one inside a Column — the same rules as the class it stands in for. `GridElement::getPlacementClass()` is the one place that answers the question. A reference may never sit anywhere inside a shared subtree nor root a block, which removes cycle detection entirely, and `ReorderValidator` rejects any move whose source and target sit on different sides of a shared boundary.
  - **Independent publish.** The reference declares no `$owns` to its block, so page publish stops at the boundary and a block is published from the library on its own schedule. A page zone is one `Sort` sequence over both root classes, so placements sort, reorder, publish, archive and duplicate alongside Sections.
  - **A placed block renders read-only in the page editor.** `SharedBlockFrame` provides `PlacementContext`; the editable components consume it to drop drag handles, add buttons, toolbars and title links and to disable the column size/offset pickers. Actions live on the frame's own bar: open the block in the library, or remove this placement from this page. A placement standing in for a Row or Column is sized like the element it stands in for, so a mid-level block does not collapse the grid around it.
  - **Placeable from every insertion point.** `PlacementMenu` puts the shared route beside the local one everywhere a page can gain an element — a caret beside the add button on the add-child strips, a chip beside the column insert control — instead of a picker hanging off section and row bodies. The picker names each block's root type, its page usage and its publish state before the author commits, navigates by keyboard (`aria-activedescendant`, so focus stays put), and can insert at the head of a zone as well as after a sibling.
  - **Created in the library, in any root shape.** `SharedBlockService::create()` writes the block and its root in one transaction and the root's own write scaffolds the rest, so a block is never handed over empty. `SharedBlockAdmin` swaps `GridFieldAddNewButton` for `GridFieldAddSharedBlockButton`, a `GridField_ActionProvider` whose every shape is a `GridField_FormAction` carrying its root class. The stock `item/new` route is closed: it yielded a rootless block that could only ever grow a Section root.
  - **Converting existing page content into a block** is offered from the editor. It is draft-only, so live keeps rendering the old subtree until the block is published — the editor's `notPublished` badge is the mitigation, and the behaviour is pinned by tests.
  - **Deleting a block is always allowed; the MODE is mandatory.** `SharedBlock::canDelete()` does not veto on usage, because the author is the only one who can say what the consuming pages should be left with. The block's edit form offers two named actions — "Delete and remove from N pages" (archives every placement) and "Delete and keep a copy on each page" (replaces each placement with an independent copy first, publishing the copy where the placement was live) — resolved server-side at render time, with an unplaced block offering a single "Delete block" because there the two outcomes are identical. Both reach live without republishing the consuming pages. `onBeforeDelete()` archives every remaining reference on both stages.
  - **Fluent: blocks are locale-scoped and page localisation carries them.** A block's subtree belongs to the locale it was created in; `SharedBlockLocaliser::ensureLocalised()` materialises it in a target locale from the page-copy hooks and from `place()`. See the entry under Changed for what that means across pages.
  - **A Shared Blocks CMS report** naming each block's root type, alongside the existing Grid Elements report.
  - Managing a block requires PAGE access (`CMS_ACCESS_CMSMain`) — see Changed.
  - Documented in [`docs/usage/shared-blocks.md`](docs/usage/shared-blocks.md), with English and Dutch translations for everything the feature adds and an E2E spec covering the library, the picker, mid-level placements, the read-only frame and both delete modes.

- **`BackfillGridZoneTask`** (`sake tasks:backfill-grid-zone`) — the one-time `Zone` back-fill described under Upgrading. It lives in `src/Task/OneTime/Beta4/`, namespaced per release so one-time tasks can be pruned as a group.

- **A grid editor guide** ([`docs/usage/grid-editor.md`](docs/usage/grid-editor.md)) — `docs/usage/` was entirely developer-integration, so nothing described the editing experience the module exists to provide. Covers anatomy, width/offset, viewports and overrides, drag and drop, the publish-state signals, the element action set, and the keyboard model. Two behaviours are documented as they are rather than as they look: collapse state persists per grid area in `localStorage`, and three of the four grid-area header buttons are disabled placeholders for actions the design specifies but the editor does not implement yet. [`docs/README.md`](docs/README.md) is a new index for anyone browsing the folder.

- **Screenshots are generated, not hand-captured** — a `docs-page` fixture builds a small, deliberately realistic marketing page exercising the layout features the guides talk about, and `npm run docs:screenshots` captures `docs/images/` from it. It runs from its own Playwright config (`task test-e2e` runs `npx playwright test` with no project filter, so a screenshot project in the main config would rewrite the images on every E2E run) and refuses to write under any adapter but Bootstrap, since the guides name Bootstrap's column count and viewports in their prose.

- **Self-hosted Poppins and the missing token layers** — the design sets Poppins on every element in the editor while the chrome inherited the CMS admin stack, and the token layer covered only colour, radius and elevation, so sixteen partials hardcoded type and the 4/8/12/16 spacing scale. Adds font-family and ramp, a strict 4px space scale and the control sizes the design uses, and ships Poppins 400/500/600 as self-hosted woff2 (latin and latin-ext subsets, ~24 kB on a typical page). Self-hosted rather than CDN so the CMS keeps working offline and behind a strict CSP, and so no admin session leaks to a third party on every page load. Licensed SIL OFL 1.1, licence included.

### Changed

- **BREAKING: managing a shared block requires PAGE access, not the library's own section code** — `SharedBlock::canEdit()`/`canCreate()`/`canDelete()` checked `CMS_ACCESS_<SharedBlockAdmin FQCN>`, so the library was a separately grantable capability. A shared block is page content maintained in one place: whoever may edit the pages that show it may maintain it, the same authority an ordinary block on a page carries. All three now check `CMS_ACCESS_CMSMain`, and `SharedBlockAdmin::$required_permission_codes` gates the library SCREEN on the same code so the API and the UI can no longer disagree. `canView()` stays on the broad CMS gate. This WIDENS access: any page editor can now create, edit and delete library blocks, including blocks placed on pages they cannot themselves edit — `SharedBlockDeleteMode` remains the informed-confirmation step for the latter. It is also what lets page localisation localise the blocks a page places rather than skipping them for an author holding no library grant.

  The permission string is the literal `'CMS_ACCESS_CMSMain'` and must not be written as `'CMS_ACCESS_' . CMSMain::class`: `SilverStripe\CMS\Controllers\CMSMain` registers its code under the SHORT name in `providePermissions()` and declares the same short name in its own `$required_permission_codes`, so the FQCN-suffixed variant is a code nobody is ever granted and would silently deny every non-admin.
- **Localising a page now localises the shared blocks it places** — copying a page to a locale carried its placements but not the blocks behind them, so the copy rendered a row of empty frames with nothing telling the author the fix was to localise each block by hand in the library. `SharedBlockLocaliser::ensureLocalised()` now materialises a block's subtree in the target locale, called from the page-copy hooks and from `SharedBlockService::place()` — the latter closes the same gap for an author working directly in a second locale, where placing a block that existed only in another locale was previously refused outright with `BLOCK_EMPTY`. The block RECORD stays a single cross-locale row, so placements still point at the same id and content is never forked into a second block.

  The idempotency guard lives in the localiser rather than at each call site, so it only ever clones into a locale that holds nothing: a translation already made in the target locale is never overwritten, a second copy of the same page adds nothing, and two pages placing one block cannot produce two subtrees for one locale. Localising is deliberately **additive and cross-page** — blocks are shared, so giving one content in a locale means every other page in that locale placing it starts rendering too. Copy creates but clear does not destroy: clearing a locale from a page leaves block subtrees alone, since the block may serve other pages in that locale. `LocalisedSubtreeCloner::cloneSubtrees()` now returns the nodes it wrote (previously `Result<null>`) so the page copy can find the placements it just carried.

- **BREAKING (upgrade step required): `Zone` moved from the root-element subclasses to `GridElement`** — `Zone` was declared on `Section` and again on `SharedBlockReference`, each with its own index, and is meaningful only when the element's parent is a page. Because it lived on subclass tables, `GridElement::get()` could not filter it, so every read of a page's root elements fanned out to one query per root class and merged the slices in PHP (`OrmGridElementRepository::findByParents()`), and every root-level Sort assignment took a `max('Sort')` per class (`GridElement::ensureSortSet()`). `ElementPlacementService` had to read the value through an untyped `getField('Zone')` because the base class had no property. It is now one column on the base table with a `(ParentClass, ParentID, Zone, Sort)` index alongside the existing `(ParentClass, ParentID, Sort)`, so a zone's whole root sequence comes back from a single indexed read and `$element->Zone` is typed. `GridElement::getZoneValue()` and `ElementPlacementService::zoneOf()` are gone (both existed only to work around the subclass column); `Section::getCMSFields()` is gone too, since the base class now hides the scaffolded field. Behaviour is unchanged. **See Upgrading — `dev/build` alone leaves the data behind.**
- **`GridElement::getPlacementClass()` replaces `instanceof SharedBlockReference` at the call site** — a placement is judged by the class its block is rooted at, but each consumer resolved that for itself and the ones that forgot silently mis-handled placements. The new method answers `static::class` for an ordinary element and the block's root class for a placement (`null` when the block is missing or empty), so `PlacementRulesTrait` and `ReorderValidator` now ask the element instead of testing its type. `SharedBlockReference::getEffectiveRootClass()` is unchanged and still available; it is what the override delegates to.
- **BREAKING (custom adapters): `GridAdapterInterface` gains `getBaseColumnClass(): ?string`** — the method already existed on `ContentLayoutAdapterInterface`, where only the media block could reach it, while the grid's own columns needed it too (see below). It is now declared on both; `GridAdapter` implements it once, so every preset and every adapter subclassing it is unaffected. A custom adapter implementing `GridAdapterInterface` from scratch must add the method — it is already required to implement both interfaces, so in practice it has one.
- **BREAKING (project CSS): Sass replaced with plain modern CSS, and BEM names flattened** — the 22 SCSS partials become plain CSS with native nesting (flattened by esbuild at build time, so the shipped bundle has no nesting dependency) and `sass-embedded` is dropped entirely. `__`/`--` names become flat kebab-case (`ssgrid-block-part`) so every class greps straight to its CSS and its TSX; modifiers move to their honest foothold (`data-variant` on dialogs, buttons, add-child wrappers and the drag handle; `:any-link` for the clickable element card; `:has(input:disabled)` for the width picker; `data-default`/`data-overridden` on the settings table rows); and the eight mixins and three `@extend` placeholders become utility classes composed in `className` and parameterised by `--ssgrid-*` custom properties (`ssgrid-card-surface`, `ssgrid-title`, `ssgrid-focus-ring`, `ssgrid-truncate`, `ssgrid-visually-hidden`, `ssgrid-type-icon-chip`, `ssgrid-popover-*`). Editor chrome class names are semi-public for a vendor module, so project CSS overriding them must be updated.
- **The viewport tab strip is now a picker** — the strip needed ~797px for Bootstrap's six viewports and the CMS edit panel gives it 598px in split mode, the width an author gets on load; `flex: 1 1 0` could not absorb that because a tab will not shrink past its min-content, so it overflowed and the whole edit form scrolled sideways to reach a viewport tab. The control is now a single button naming the current viewport, opening a menu holding every viewport (as `menuitemradio`) and every reset scope in separate groups — one row at any width, for any adapter, however many viewports it declares. It sits in the grid area header's leading slot, marks the adapter's default viewport with a neutral pill (a width set there applies everywhere; the same change anywhere else records an override against it), and carries `data-viewport` for a stable read of the active viewport.
- **Reset-overrides is a scoped menu, not a mode-switching button** — the old control was one button whose destructive scope flipped on a label swap driven by a *different* control: standing on the adapter's default tab it read "Reset all" and wiped every override on the page, anywhere else "Reset viewport". Which tab meant "wipe everything" was therefore adapter-dependent (`md` on Bootstrap, `sm` on Tailwind, `desktop` on Bulma) and "reset all" was unreachable from any other tab; the control also appeared and vanished while tabbing between viewports, shifting the layout under the cursor, and the number of columns affected was revealed only after the author had committed to opening the confirm dialog. The menu now lists each overridden viewport by name with the columns it would clear, plus a permanent "all viewports" entry — permanent because overrides written under a viewport key the current adapter does not declare are reachable only through the aggregate, which clears by the ABSENCE of a viewport rather than by key. Scope is passed explicitly to the hook, so the active viewport no longer decides anything.
- **Unpublished work rolls up the tree, and the marks say which kind** — the editor drew one orange dot and one orange ring at every level, both driven by that element's own status, which conflated two facts and left the more dangerous one invisible: a modified block inside a collapsed section showed nothing at all until the editor expanded it. Now the ring means "unpublished at or below this element" and the pill means "this element" — with the pill's label separating draft from modified, since a never-published block is exactly as hidden inside a collapsed section as a published-then-changed one, and both call for the same remedy. The ring stays orange rather than the design's brand purple: purple is the interaction hue of focus rings, add-child outlines, the drag overlay and the drop-target rings, so a modified block was pixel-identical to a column lit up as a drag target. The pill's text uses `--ssgrid-color-unpublished-700`, which clears 4.5:1 on its own tint where the design's `#fe9a00` measures 1.98:1. `ModifiedBadge` → `StatusBadge`, `ModifiedIndicator` → `UnpublishedIndicator`, `hasModifiedDescendant` → `hasUnpublishedDescendant`, and the `--ssgrid-*-modified-*` tokens → `--ssgrid-*-unpublished-*`.
- **Element actions fold into the kebab in narrow columns** — an element card's six-icon action row needs 156px and shares the header with a drag handle, a type chip and their gaps: 220px before the title gets a pixel, so in anything narrower than a full-width column the title was crushed to zero width and the icons spilled past the card edge. Below 360px of header content the row now folds into the overflow menu, measured with a `ResizeObserver` rather than inferred from the column's span — the same 4/12 column is roomy on a wide monitor and cramped with the preview pane open. `ElementActions` builds one action list and renders it two ways, which also widens the **column** kebab: it previously offered only duplicate, duplicate-to and archive and now carries history, open and edit too, closing the one place those were unreachable except through the title link. A browser without `ResizeObserver` degrades to the roomy layout.
- **Width and offset pickers are labelled the way the design reads them** — the editor showed "4/12" and "none", leaking the grid's column count into every label and breaking the shape of the offset list. Width now reads "4 columns" (pluralised), and offset follows the adapter's own strategy rather than picking one wording for everyone: margin offsets (Bootstrap, Bulma) emit `offset-N` and read "Offset 2", while grid placement (Tailwind) emits `col-start-N` and reads "Start 3" — the start line the class actually uses, since labelling a stored offset of 2 as "Offset 2" would contradict the `col-start-3` the adapter generates. The `+1` that was hardcoded in `buildColumnStyle` now lives in `getOffsetStartLine`, so the label and the class cannot drift.
- **The grid editor root is one value instead of three** — the editor carried `pageId` + `zone` + `rootType`, where `pageId` held a BLOCK id whenever `rootType` was `'sharedBlock'`, so every consumer re-derived which tree it was looking at. All three collapse into one discriminated union, `EditorRoot`: `{ kind: 'page', pageId, zone, version? } | { kind: 'sharedBlock', blockId }`. `fetchElementTree` + `fetchSharedBlockTree` collapse into `fetchTree`, `useElementTree` + `useSharedBlockTree` into `useEditorTree`, and `editorTreeQueryKey` into `treeQueryKey`; `DuplicateToDialog` takes `currentPageId: number | null`, requiring an explicit pick in the library editor where the context's page id was a block id. Every mutation now takes the root, so `useStandardMutationOptions` invalidates the entry the editor actually renders — only `useReorderElement` did that before.
- **E2E fixture cleanup is declared per class, not inferred from the data (`wedevelopnl/silverstripe-e2e` 0.1.2 → 0.2.0)** — `reset()` used to archive pages whose `URLSegment` started with `e2e-` and whose `ClassName` was allowlisted, so by construction it only ever saw records that are pages and carry a URL. A shared block is a library record with neither, and every fixture load and every convert-to-shared spec left one behind until a dev database listed dozens of identical blocks in every picker. The grid worked around that with a `GridFixtureLoader` subclass sweeping blocks nothing placed — which first had to purge placements whose page was already archived, because those rows outlive the page and count as placements. The module now takes a `purge_classes` list and deletes every record of those classes and their subclasses on both stages, however it was created, so the subclass is deleted and `_config/dev.yml` declares `Page`, `GridElement` and `SharedBlock` instead. Contributor-facing only — `_config/dev.yml` and `tests/` are `export-ignore`d, so no installed package changes — but the blast radius of a reset is wider than it was: content you authored by hand in one of those classes is deleted along with the fixture data, and every fixture load (`task seed-fixture` included) resets first. `fixture_page_classes` keeps only its navigation role, and the `e2e-` URLSegment prefix is now a readability convention rather than a load-bearing rule.
- **Stylelint dropped; Biome now lints and formats the CSS** — the Sass-to-CSS migration left the QA stack split across two linters, and Biome was never actually pointed at the stylesheets (`biome.json` matched only TS/JS paths), so nothing formatted them at all. `client/src/styles/**/*.css` joins Biome's file set with all 31 applicable CSS rules pinned to `error` — including the ten whose default severity is `warn` or `info` — plus `useBaseline` at `newly`, matching the CMS-only audience. `noHexColors` is exempt in `tokens.css` alone, so raw hex is now confined to the token layer and component CSS must reach for a `--ssgrid-color-*` variable. `nursery/noUnusedClasses` stays off: it only scans HTML/JSX and would report every class used from a `.ss` template as dead. Two conventions have no Biome equivalent and are no longer machine-checked — the flat kebab-case selector pattern and the four-level nesting cap. Contributor-facing: `npm run lint:css`, `lint:css:fix`, `lint:js` and `lint:js:fix` are gone; `npm run lint` covers everything and `npm run lint:fix` applies what is fixable.
- **The README leads with the editor, not a requirements list** — it opened with a one-line description and went straight to requirements, so a reader could install the module without ever learning what it looks like or why it exists next to Elemental. Now: the editor screenshot, a "Why" placing the module between a flat block list and a page builder, the content model illustrated with the same tree in the editor, the responsive story with the override picker beside it, then a numbered integration. `SS_GRID_ADAPTER` is set BEFORE `dev/build` in that sequence — it has no default and throws at container boot, so the previous ordering could not actually succeed.

### Fixed

- **"Duplicate to another page" was unreachable for every shared-block placement that is not leaf-rooted** — `GridController::apiDuplicateTo` derived the expected target parent from `NodeType::fromClass($element::class)`, which classifies a `SharedBlockReference` as a leaf `Element` whatever it stands in for, and so demanded a `Column` parent. A section-rooted placement's only legal target is the page root, so the request failed the type check with `400` and the action could never succeed; a row- or column-rooted one was refused the same way. It now resolves the target from `getPlacementClass()`, and answers `422` when the block is empty (nothing to stand in for). `GridElementService::validateOwnership()` had the matching defect — it branched on `$element instanceof Section` to decide whether the target parent was the page, so a placement fell through to the nested branch and asserted the page was a `GridElement`; it now branches on the target parent itself. A duplicated placement also kept `Zone = ''` because the clone's zone was assigned only when it was a `Section`, which would have dropped the copy out of every zone on the target page.

- **Tailwind columns were crushed to one grid track below 640px** — a Tailwind row rendered `grid grid-cols-12` with no breakpoint prefix while every one of its columns rendered `sm:col-span-12`, so below 640px no `col-span` rule matched and each column fell back to `grid-column: auto` — one track out of twelve, roughly 8% of the row. The cause was structural: `ColumnClassResolver` always emits a width class at the smallest viewport and `getWidthClass()` drops the prefix only for `base_viewport_key`, which Bootstrap names `xs` and Bulma names `mobile` (both at `min_width` 0) while Tailwind left it `null`, having no name for a tier that IS the unprefixed utility. Tailwind now models that tier as a synthetic `base` viewport at `min_width` 0 and names it as `base_viewport_key`, making every shipped preset structurally identical: smallest viewport at zero width, emitting the framework's unprefixed form. `base_hide_class` gains `hidden`, previously unreachable and empty — which would have emitted a bare `''` into the class list the moment a column was hidden at the base viewport. The 640px `sm` breakpoint is preserved rather than folded in, so the editor keeps all five Tailwind breakpoints and gains a sixth "Mobile" row; `default_viewport` stays `sm`. `testSmallestViewportIsTheBaseViewport` pins the invariant across all three presets. Stored content needs no migration — the base viewport carries no overrides, so `sm:col-span-12` simply becomes `col-span-12`.
- **Grid columns never carried the framework's base column class** — `base_column_class` was declared on the adapter (Bulma sets it to `column`) but only ever read by `BlockMediaExtension`, so the grid's own columns rendered as `<div class="is-6 is-12-tablet">`. Every Bulma width, offset and gutter helper is written `.column.is-{n}`, so on Bulma none of them matched and column settings had no effect on the frontend at all — the CSS was inert rather than wrong, which is why it went unnoticed. `ColumnClassResolver` now emits it ahead of the viewport classes. Bootstrap and Tailwind set it to `null` and their output is byte-identical.
- **Bulma columns ignored their width below 769px** — the base viewport emitted the unsuffixed `is-{n}`, which Bulma scopes to `@media (min-width: 769px)`; its `is-{n}-mobile` counterpart is scoped to `@media (max-width: 768px)`. Neither covers 0px upwards alone, so the phone band had no width rule and every column rendered full width regardless of its settings — the same gap the Tailwind base viewport had, reached from the opposite direction (a class with no infix that is nonetheless breakpoint-scoped). `BulmaAdapter`'s `base_width_format` / `base_offset_format` now emit both halves (`is-6-mobile is-6`), so a base format may return several space-separated classes. Rendered output above 769px is unchanged, and stored content needs no migration. Bulma columns are now sized from 0px up but still stack below 769px, where `.columns` is not yet a flex container: adding an `is-mobile` row modifier would fix the stacking but pulls in Bulma's unscoped `.columns.is-mobile > .column.is-{n}` rule, whose extra class of specificity would make the base width outrank every larger-viewport override.
- **Page templates using `$Sections` rendered no shared block placements** — `$Sections` is a Section-only relation. The quickstart, the render-chain example and the dev harness page template all still used it, so a copied integration silently dropped every placement. See Upgrading.
- **The shared block library offered one-click removal that could not ask what it meant** — every row carried an Archive button calling `doArchive()`, which deletes the record, fires `SharedBlock::onBeforeDelete()` and archives every placement — "Delete and remove from N pages" behind nothing but the generic "are you sure you want to archive?" confirm, on both stages, without the consuming pages being republished. Both the archive AND the delete action are removed, not just the archive: `GridFieldArchiveAction::augmentColumns()` is what strips the stock `GridFieldDeleteAction` for a versioned model, so removing the archive alone would have promoted the row action from an archive to a permanent delete. Removal now exists in exactly one place — the block's own form, behind the two actions that name their outcome.
- **The kebab trigger painted nothing** — `font-icon-dot-3-h` does not exist; the admin icon font ships `font-icon-dot-3`. The trigger kept its box, its testid, its handler and its 16px hit area and rendered no glyph, so the actions menu was there and working but undiscoverable — worst on columns, whose only actions affordance is that kebab, and which therefore appeared to have no way to duplicate or archive at all.
- **Section drop targets were never highlighted** — `SectionChrome` renders `data-drop-target` from a real drag state and five unit tests pin the attribute, but no CSS rule ever painted it, so dragging a section over another gave no feedback while the row and column levels both highlighted.
- **Falsy i18n parameters left the raw placeholder in the output** — SilverStripe's `ss.i18n.inject` replaces with `map[key] ? map[key] : match`, so `t('…', '{count} offset', { count: 0 })` rendered a literal `{count} offset` in the CMS. Every call now routes through our own faithful substitution (the dictionary lookup still comes from `_t`), which fixes the whole class rather than one caller. The same substitution also stopped going through `String.replaceAll` with a string replacement, which interprets `$$`, `$&`, `` $` `` and `$'` — a block titled "Q4 $$ report" announced "Move Q4 $ report".
- **A one-column row read "1 columns"** — the key was a bare `{count} columns` with no singular, which the drag overlay had already solved for the same noun. `COLUMN_COUNT` splits into `_ONE`/`_MANY`; Dutch gains "{count} kolom".
- **Header chrome could spill past its card at narrow column widths** — titles carried `min-width: 0` and so shrank to nothing as flex items (a name vanished entirely instead of truncating), and the layout pickers could neither grow nor shrink because `%ssgrid-popover-anchor`'s `flex: 0 0 auto` won on source order at equal specificity. Titles are floored at 4rem and truncate; the pickers ask for 7rem each, share the surplus and wrap to a line each below that; and where the column is narrower than the header's own furniture — a 4/12 span in a slim CMS panel leaves under 70px of content box — the element card header and column toolbar wrap rather than overflow. Verified at 12/12, 8/12 and 4/12 spans.
- **The status pill pushed headers into wrapping** — badges on both draft and modified made them common rather than rare, and each costs 56px in a header that was already tight. The pill is an enhancement, so it is now the first thing to go: container queries hide it below the measured width at which each header wraps, visually only (`display: none` would drop the label from the accessibility tree, and a screen-reader user has no ring to fall back on).
- **A shared block placed on exactly one page read "used on 1 pages"** — `SharedBlockFrame` interpolated a count into one `CHIP` string, where `SharedBlockPickerDialog` beside it already picked between a singular and a plural key. One page is the common case for a freshly shared block, so the frame's own chip was the most-seen text in the feature and the one that was wrong. Adds `CHIP_ONE`, in English and Dutch.
- **The shared blocks guide shows the library UI it describes** — the split add control and the four root shapes behind its caret, the read-only frame with its chip and status marker, and the block edit form's two delete outcomes were prose-only, in the part of the product that changed most this release. Captured from the `docs-page` fixture like the rest; the fixture gains a second page so a placement exists to photograph, declared after the home page so every existing capture is unaffected.
- **The `AssignGridLocaleTask` recipe in the Fluent guide could not load on SilverStripe 6** — the sample readers are told to paste into their own project declared `run($request): void`, the SilverStripe 4/5 `BuildTask` signature. In 6 that is an incompatible override of `run(InputInterface, PolyOutput): int`, and the abstract `execute()` it never implemented is a second fatal, so the class failed to load rather than doing anything wrong at runtime. Rewritten against the current API, with `$commandName` — which is what names a task on the CLI and in its URL, not the class name.
- **Documented CLI invocations use the SilverStripe 6 command names** — the guides spelled tasks as `sake dev/build flush=1` and `sake dev/tasks/<name>`. Both still resolve as registered legacy aliases, so nothing was broken, but each run emits a deprecation notice — including the mandatory `Zone` back-fill above, which is the first thing an operator runs on upgrade. Now `sake db:build --flush` and `sake tasks:<name>` (and `--module=` rather than `module=` for the i18n collector). Entries for earlier releases keep the spelling that was current when they shipped.
- **The Bulma column class in the README was not a Bulma class** — the framework-agnostic example rendered width 8 as `is-8-md`, but Bulma's viewports are `mobile`/`tablet`/`desktop`/`widescreen`/`fullhd` and it has no `md`. The example named one breakpoint across all three frameworks, which only Bootstrap and Tailwind share; it now shows each framework's own.
- **Only one of the two CMS reports was named** — the README and the `composer.json` suggestion for `silverstripe/reports` still described it as adding "the Grid Elements report"; the Shared Blocks report added in this release needs the same optional dependency.

### Accessibility

- **Dialogs are now named** — the three dialogs rendered a heading but never pointed at it, so screen readers announced an unnamed dialog. `aria-labelledby` (and `aria-describedby` for the confirm message) wire to the elements already on screen.
- **The element toolbar is a single tab stop with arrow keys** — the action row announced `role="toolbar"` but every button was its own tab stop and the arrow keys a toolbar promises did nothing: on a page of element cards that is a dozen-plus tab stops per card and a keyboard affordance that silently fails. It now follows the W3C APG toolbar pattern — one tab stop, ArrowLeft/ArrowRight between controls, Home/End to jump, clamping at both ends, with the overflow trigger as the last stop.
- **The duplicate-to listboxes navigate by arrow key** — they handled Enter/Space per option but no arrow keys and put every option in the tab order. They move onto the `aria-activedescendant` pattern the actions menu and settings picker already use; disabled pages stay navigable but refuse to activate. That navigation core is now shared as `useRovingList`, with `useRovingPopup` keeping open/close, outside-click dismissal, Escape and focus restore on top.
- **Collapse toggles point at the region they control** — every toggle carried `aria-expanded` but nothing said what it expands, so the disclosure relationship was never exposed. `CollapseToggle` now requires a `controlsId` and renders it as `aria-controls`.
- **Focus survives an in-flight insert** — both add buttons set `disabled` while the create mutation was pending, and the browser blurs a button the moment it becomes disabled: submitting threw keyboard focus back to the top of the document, and the label swap to "Adding …" — the only progress signal either button has — went unannounced because nothing was focused to announce it. They use `aria-disabled` instead, so the button keeps focus and the changed accessible name is announced as progress; each handler guards on `isPending` itself, since `aria-disabled` does not block the click.
- **The roving list could point at an option that does not exist** — `handleNavigationKeyDown` derived `last` as `itemCount - 1`, which is `-1` on an empty list, and the clamp effect only ever lowers the index, so a negative one survived the list refilling. Reachable today: the duplicate dialog renders its page listbox for a search that matched nothing, where ArrowDown or End left `aria-activedescendant` pointing at a missing id and Enter read `pages.data[-1]`. `last` is floored at 0.
- **The active option is scrolled into view** — moving the active item no longer moves DOM focus, so the browser stopped scrolling it into view; in a list capped at 320px showing roughly nine of up to fifty pages, the highlight walked off-screen and Enter selected a page the user could not see.
- **Container titles rendered in admin link blue** — jQuery UI's admin theme carries `.ui-widget.ui-widget-content a` at (0,2,1), which outranks a bare `.ssgrid-*__title a` at (0,1,1), so `color: inherit` never applied. Qualifying with the editor root and `:any-link` reaches (0,3,1) and wins without an `!important` arms race.
- **Muted text no longer fails contrast** — dimming had drifted to five values across three meanings, and black at 0.5 opacity is `#808080`, 3.95:1 on white, painting 12px group headings. Text now takes `--ssgrid-text-muted` and opacity is reserved for whole boxes.
- **Keyboard drag and drop remains unimplemented, and is now documented as such** — the obvious fix (add dnd-kit's `KeyboardSensor`) quietly produces wrong drops rather than no drops. The three reasons the pointer-only design resists it are written down with the line of code that gates on the pointer in each case, in the drag-and-drop architecture doc and in the editor guide alongside the one workaround that exists.

### Performance

- **A page zone's root sequence is one indexed read** — see the `Zone` hoist under Changed. Previously one query per root class per read, plus a `max('Sort')` per class on every root-level Sort assignment.
- **The editor no longer runs a second, disabled tree query** — `EditableGridEditor` ran both the page-tree and block-tree queries with one disabled; the `EditorRoot` union collapses them into one.

### Dependencies

- `wedevelopnl/silverstripe-e2e` 0.1.2 → 0.2.0 (see Changed; pinned in three places — the module's `composer.json` and both container manifests)
- PHPUnit 11.5.56 → 12.5.33, `phpunit/phpcov` 10.0.1 → 11.0.4 (held on the 11.x line: 12.x requires PHP 8.4 against this module's 8.3 floor), `infection/infection` 0.34.0 → 0.35.0, PHPStan 2.2.5 → 2.2.8, `phpstan/phpstan-deprecation-rules` 2.0.4 → 2.0.5. The module's own range moves to `phpunit/phpunit ^12.0` and `infection/infection ^0.35`.
- Stryker 9.x → 10.0.0 (core, `typescript-checker` and `vitest-runner` move together — the plugins peer-pin core's exact version)
- `@biomejs/biome` 2.5.8 → 2.5.10, `vitest` / `@vitest/coverage-v8` 4.1.10 → 4.1.11, `@testing-library/jest-dom` 7.0.0 → 7.0.1, `@testing-library/user-event` 14.6.3 → 14.6.5, `@vitejs/plugin-react` 6.0.5 → 6.1.0, `js-yaml` 5.2.3 → 5.3.0, Vite 8.2.1 → 8.2.2
- Removed: `sass-embedded`, `stylelint`, `stylelint-config-standard-scss`
- `client/js` joins the `expose` list — it carries the standalone admin-chrome script the library's add control renders markup for

### Developer Experience

- **The container harness installs from a committed lock** — the entrypoint had no lock, so every container start re-resolved the whole dependency graph against Packagist: hundreds of metadata requests, twelve times per CI pipeline. That is both the surface the transport failures land on and a reproducibility hole — with `minimum-stability: dev` and `recipe-cms ^6.0`, the same commit could resolve to different SilverStripe packages morning and afternoon. `.docker/app/composer.lock` and `composer.fluent.lock` are COPYed into the image and `config.platform.php` is pinned to `8.3.0`, since one lock serves the 8.3/8.4/8.5 matrix legs and must hold a set installable on the lowest. A weekly workflow regenerates both and raises a PR, so the SS6.x float is still followed — deliberately, in a change CI can gate. Composer does NOT re-check a path package's requires when installing from a lock (verified against 2.10), so `task verify-lock` re-resolves just the module and fails if that would change any other locked package; it runs once per pipeline in the static-analysis job.
- **CI flake, diagnosed and bounded** — three changes against the two shapes that produced 63 red jobs in 30 days. Composer's install at container boot retries up to three times with linear backoff, but only on exit 100 (a transport failure); any other code is deterministic and must surface on the first attempt. The app services get `restart: on-failure:3` and Playwright two retries under CI, so one app crash costs roughly one boot instead of the 25 specs after it. And a composite action dumps service state, per-container exit code and `OOMKilled` flag, the last 500 log lines and runner disk/memory when a Docker job fails — it exits 0 so it can never mask the failure it is explaining. The exit code alone separates the candidates: 100 is composer losing the network, 137 the kernel reclaiming the container, 139 a segfault.
- **The healthcheck waits for the port, not just the bootstrap** — the entrypoint touched its ready marker and then `exec`ed frankenphp, so the check passed while the port was still closed: `up --wait` returned, CI moved on, and the first navigation could land before Caddy had issued its local certificate (`net::ERR_CONNECTION_CLOSED`, which reads exactly like a flaky first spec). A connection probe now sits beside the marker; neither half is sufficient alone.
- **`task qa` no longer races itself from cold** — Task runs deps concurrently and neither bring-up named its service, so each brought up its whole profile: `ensure-up-fluent`'s bare `up -d --build` recreated the `app` container `ensure-up` had just declared ready, and from cold both raced to create the shared `db`. Each `up` now names its service, and the two bring-ups are sequential cmds of `qa` rather than parallel deps.
- **Dependabot groups peer-locked npm families** — a lone `@stryker-mutator/vitest-runner` bump against a pinned core failed `npm ci` with ERESOLVE on all six node jobs, on every such PR (18 red jobs in one day, none of which a re-run could clear). Families whose members peer-depend on each other's exact version now arrive as one resolvable PR.
- **`npm run check:icons`** — a typo'd `font-icon-*` class fails silently (the element keeps its box, its testid and its handler and renders no glyph), which is exactly how `font-icon-dot-3-h` shipped. Rather than assert glyph names per component — a convention the codebase deliberately avoids — one check asserts the invariant: every `font-icon-*` hardcoded in production source must exist in the admin icon font. It also catches an admin upgrade renaming or dropping a glyph, and is wired into both `npm run qa` and its own CI step.
- **Unused imports, variables and parameters now fail the build** — `correctness/noUnusedImports` is warn-severity in Biome's recommended preset and `biome lint` exits 0 on warnings, `noUnusedVariables` was explicitly set to warn, `noUnusedFunctionParameters` defaults to it, and no tsconfig sets `noUnusedLocals` as a backstop — so the whole dead-code class was advisory, and six dead imports reached CI green.
- **Production and test TypeScript projects, and the E2E project, are all typechecked** — `npm run typecheck` now runs `tsconfig.json`, `tsconfig.test.json` and `tests/E2E` in sequence.
- **The PHP and JS suites' shared fixtures each have one owner** — the three PHP suites had accumulated the same setup rituals and doubles re-typed per file, several already diverged (two copies of a PSR-3 interpolation helper would fatal on an array context where a third guarded it). `RecordingLogger` replaces four anonymous `NullLogger` subclasses and three interpolation helpers, `TaskRunner` eleven copies of the BuildTask invocation block, `DisablesAutoScaffolding` a pair repeated across ~32 files, `GridTreeFactory` the page-section-row-column chain re-typed ~112 times across 21 files, plus `MigrationTestCase`, `FluentGridTestCase`, `LegacyElementFactory` and `AssertsSectionHierarchy`. On the client side the dnd-kit sortable mock sat inline in five tests, the `HTMLDialogElement` stub in six (two of them inert `vi.fn()`s, which is why those files documented workarounds in place of `toHaveAccessibleName`), and two suites exported structurally different fixtures under the same `buildTwoColumnTree` name. Redundant re-pins were deleted only where a named owner already asserted the same thing or more.
- **Repeated CSS treatments have one owner, and redundant declarations are gone** — five recipes were copied between three and twelve times each with copies already drifting (the focus ring alone was hand-copied at 12 sites across 6 partials with three different offsets and nothing recording which deviations were deliberate). A second pass removed declarations that were no-ops against what `.ssgrid-editor` already hands its subtree, and merged four families — icon-font geometry, the disabled flyout row, the dialog's primary/danger buttons, and the per-container drop-target ring.
- **Two contributing guides collapse into one** — `CONTRIBUTING.md` and `docs/contributing.md` covered the same ground and had already drifted (the root file described the dev stack as "Caddy, PHP, MySQL 8" where the docs copy had what `.docker/Dockerfile` actually builds). The root file survives, since that is the one GitHub surfaces. The "see CLAUDE.md for the architecture" pointer is dropped: CLAUDE.md is generated agent instructions, not the developer reference — `docs/architecture/` is.
- **The Fluent migration section moved into the migration guide** — half of `fluent.md` documented the `migrate-grid-with-fluent` task while the migration guide's own "Multi-locale" section was a one-line stub pointing away, so a reader migrating a Fluent site had to hold both files open. `fluent.md` keeps setup, per-locale isolation, copy/clear behaviour, and the `AssignGridLocaleTask` recipe for enabling Fluent on grid content that already exists — a different operation, now named as such. The moved section also had a broken table (a warning row sat between two body rows, ending the table early and dropping two rows out of it).
- **E2E diagnosis** — the drag helpers take a label at every call site and give their waits a 10s budget of their own, so a `waitForResponse` timeout now names the drag and the number of `/api/reorder` requests actually fired: zero means the drop produced no mutation, non-zero means the request went out and the response did not come back — different bugs, previously indistinguishable behind one `helpers/drag.ts:258`. The build-page spec resets fixtures in `beforeEach` rather than `afterAll`, so a failed attempt no longer leaves its URL segment occupied and sends the retry to a stale draft.
- **`vite.config.ts` → `vite.config.mts`** — the package has no `"type"` field, so Node treats the config as CommonJS while the file itself uses ESM syntax; Vite's current loader tolerates it but warns that `configLoader: 'native'`, planned as a future default, will not. The alternative, `"type": "module"`, would relabel every `.js` in the package as ESM — including the IIFE `client/dist/js/bundle.js` and the hand-written `client/js/shared-block-add.js`, both loaded as classic scripts. Output is byte-identical.
- Audit reports are no longer version-controlled: they pin findings to a commit hash and go stale as soon as those findings are addressed.

## [6.0.0-beta.3] - 2026-08-12

### Added

- **Leading insert slot above the first section and row** — the editor offered an insert affordance in every gap and after the last child, but nothing above the first, so creating a section at the top of a page meant adding one below and dragging it up. Rows had the same gap inside a section. UI only: a `before-first` `AddChildButton` variant sends the create endpoint's existing `insertAtStart` flag. The `variant` prop becomes a discriminated union so `between` requires `insertAfterId` and `before-first` forbids it — the backend rejects `insertAtStart` combined with `insertAfterElementID`, and the union keeps that combination unrepresentable.
- **`updateLiveElementFieldMapping` migration hook** — `LivePublisher::overwriteLiveContent()` promises to stop draft-only changes leaking onto the live site but corrects only the stock `GridElement`/`ContentElement` fields. Fields a project maps through `updateElementFieldMapping` were read from the DRAFT legacy element and copied to live by `writeToStage()`, so wherever the two stages diverged, unpublished draft content went live with no way to intervene. The new hook fires with the published record and the live `LegacyElement`, right after the stock correction. It must write to LIVE only (raw `_Live` UPDATE or `Versioned::withVersionedMode()`) — the record it receives is the draft one.
- **`GridElement::getDisplayTitle()`** — the read-time `(untitled)` fallback, previously inlined in `GridNodeMapper`, is now a public method on the model and available to templates and custom code. It is the read-time counterpart of `ensureDefaultTitle()`, covering never-written elements and rows predating the write-time default.
- **`ContainerType::isChildCreatable()`** — the `class-string` counterpart to `isChildAllowed()`, for callers holding an untrusted class name rather than an instance. It also proves the name refers to a `GridElement` subclass before `Injector::create()` sees it.
- **`hide_class_overrides` adapter config** — a per-viewport hide-class exception map, so a framework with an irregular breakpoint keeps its preset a zero-method subclass.

### Changed

- **BREAKING: `allowedTypes` moved from every container node to the tree root** — allowed child types depend only on the container *type* (the hierarchy rules are hardcoded per `ContainerType`), yet every container node carried its own copy: a page with 20 columns shipped 20 identical column maps in every tree response, plus one per row and section. `apiReadTree` and the version-tree endpoint now return `{rootParent, allowedTypes, nodes}` with one map per container type. Custom API consumers reading `node.allowedTypes` off the wire must read the root map instead; the shipped frontend re-attaches the shared map to every container node **by reference**, so its internal `ElementNode` model and every consuming component are unchanged, at no per-node memory cost.
- **BREAKING: `GridTreeBuilder` renamed to `GridTreeService`; `LocationTrailBuilder` removed** — the tree finder is now one service owning tree assembly, descendant lookup, the `Class:ID` index, the ancestor walk, and parent seeding; `buildViewableTree()` returns a `GridTree` value object instead of a nested array, so controllers no longer carry a map shim. Trail *presentation* moved into `GridElementReport`, which is the only consumer. Projects injecting `GridTreeBuilder` or `LocationTrailBuilder` (including via Injector config) must update to `GridTreeService`.
- **BREAKING: `WeDevelop\Grid\Dev\MultiZonePage` moved out of the module into the Docker test harness** as `App\MultiZonePage` (`.docker/app/src/MultiZonePage.php`). It is a consumer-side page type, so the module no longer ships one at all: a `--prefer-source` install no longer gains a page type and a `WeDevelop_Grid_MultiZonePage` table it never asked for, and the published source no longer depends on the project-level `Page` class (which `silverstripe/cms` does not provide — it comes from the recipe). Dist installs were already unaffected, since `src/Dev` was `export-ignore`d. E2E fixtures and `_config/dev.yml` reference the new FQCN.
- **`controllerLink` is normalised server-side** — `getClientConfig()` published `Link()` verbatim, so every client read had to strip a trailing slash. The slash is real (SS6's `Controller.add_trailing_slash` makes `join_links()` append one), but the value is produced one line away in our own controller. It is now `rtrim()`ed at the source, making the wire contract explicit: base URL, no trailing slash.
- **Row-mapping strategies share a base class** — `RowPerSectionStrategy` and `AllRowsInSectionStrategy` held byte-identical `buildColumns()` methods and the same four-field constructor prefix, so a change to the grouping rule (consecutive elements with identical `GridSettings` share a Column — an invariant `LivePublisher`'s live reconciliation also depends on) would have silently diverged the two `--strategy` modes. Both now extend `AbstractRowMappingStrategy`. Public constructor signatures are unchanged.
- **Write-time and reorder-time placement rules are evaluated in one place** — `ReorderValidator::checkHierarchyRules()` repeated `HierarchyValidationService::validate()` almost line for line, so a change to the rule flow or the wording had to be made twice. Both now call `checkPlacementRules()` from `PlacementRulesTrait`; each keeps raising errors under its own translation keys and neither constructor gains a dependency.
- **`Column` receives its `GridSettingsResolver` via `$dependencies`** — `getColumnClasses()` resolved it through `Injector::inst()->get()` on every call. It is now bound at construction, matching the `gridAdapter` property already on the class and the project convention that DataObjects use property injection.
- **`MigrationStrategyInterface::buildHierarchy()`'s `$pageId` is documented as unused** — neither bundled strategy touches the value; the parent relationship is established by `DraftHierarchyWriter::createSection()`. The parameter stays for now (dropping it would break project strategies) with removal scheduled for 7.0.0.

### Deprecated

All of the below are annotated for removal in **7.0.0**.

- **`GridElementRepositoryInterface::findById()`** — use `findByRef()`. `findById()` has no caller left and is the unsafe one: it is neither DRAFT-pinned nor `NodeType`-scoped, so reaching for it reintroduces the ambient-stage bug `findByRef()` exists to avoid.
- **`LegacyElementReader` / `LegacyDataReader` single-ID accessors** — `getRowData()`, `getContentMediaData()` and `getContentMediaDataInLocale()` were kept "for direct lookups" after the batch-prefetch refactor removed every production caller. Use the public batched replacements.
- **`ColumnWidthPickerField::getTotalColumns()`** — the template never reads `$TotalColumns`, and the private field is already exercised through `getPickerOptions()`.
- **Unused value-object API** — `Result::map()`, `NodeRef::toKey()`, `NodeType::isDraggable()`, `GridNode::getId()` / `getParentId()`, `ValidationError::$severity` (and the `ValidationSeverity` enum, which carries a prose note rather than a tag so its own typehint does not become an error), and `ValidationErrorCode::InvalidGridSettings` — grid-settings failures reach the client as `Generic` via `WriteResult`. Docblock-only, with no runtime `Deprecation::notice()`: these are pure value objects exercised by the unit tier, which boots no framework.

### Fixed

- **`api/create` rejected custom blocks extending `GridElement` directly** — `parseCreateContentBody()` required `className` to be a `ContentElement` subclass, while every other layer expresses "leaf" as any non-container `GridElement`. A block extending `GridElement` directly — the route `docs/usage/custom-elements.md` sanctions for blocks with no HTML body — was therefore offered in the column type picker and then rejected with 400 by the very endpoint that picker feeds. The picker payload and the create endpoint now ask the same question via `ContainerType::isChildCreatable()`.
- **Bulma adapter emitted CSS classes the framework does not ship** — hiding a column at `mobile` or `fullhd`, top/bottom vertical alignment, and media ordering all silently did nothing. `is-hidden-mobile-only` / `is-hidden-fullhd-only` do not exist (the outer two breakpoints only have the already viewport-scoped plain forms), and `is-flex-start` / `is-flex-end` are really `is-align-items-flex-start` / `-flex-end`. `has-order-*` is invented and stays — a Bulma project may already ship CSS for it — but is now documented as project-supplied rather than presented as framework output. The visibility test checks each emitted class against Bulma's full transcribed hide inventory, so an invented variant fails rather than round-tripping the configured string.
- **Route parameters were cast rather than validated** — `$Param!` in `url_handlers` is a presence check only, so a required segment is not guaranteed to be numeric, positive, or non-empty. `readTree/12abc/main` resolved to page 12 and served its tree, and `readTree/5/.json` reached the action with `Zone === ''` and returned 200 (a trailing `.ext` yields an empty final segment). `requirePageId()` now validates with `min_range` 1 and 404s otherwise; `requireZone()` rejects `''`. All four `PageID` routes and all three `Zone` routes are covered by functional tests.
- **Dragging a row toward the top of its own section could silently do nothing** — no reorder request, no movement, no error. Auto-scroll shifts `droppableRects` out from under a stationary pointer (measured ~190px on one upward drag, well past `centerCrossing`'s 150px margin), so the overlap gate stopped matching the sibling it had locked onto, and the pointer was by then inside no parent rect either — falling through to the `closestCenter` distance guess, which returns the row's *own* section, where an append is a no-op. Tier 3 now runs containment, then lost-lock recovery, then the distance guess; recovery re-resolves the held sibling and is skipped during a pending cross-container move and on source depletion.
- **Duplicate-to wizard rendered blank when a list failed to load** — it branched only on `isLoading` and `data`, never `isError`, and the query client runs with `retry: false`, so one failed `fetchPages` / `fetchZones` / `fetchAcceptableContainers` left the step body empty with no message and no way forward. Each of the three steps now renders the server's error message and a Retry button.
- **Duplicate error toast on a failed duplication** — `useDuplicateAction` added a per-call `onError` on top of the one `useStandardMutationOptions` already provides. The shared handler is now the single toast source, matching the equivalent fix already made for archive.
- **Fluent locale copy was not transactional** — `copyGridFromLocale()` clones each section and then rewrites the cloned subtree to the target locale. A failure part-way through left clones carrying the *source* `LocaleID`: visible in the wrong locale, absent from the target one, and unrepairable, because the target-locale emptiness guard then saw the half-copied sections and declined to run again. The copy is now wrapped in `Transactional::run`.
- **Migration `--viewport-map` silently dropped malformed pairs** — a pair that does not split on `=` was skipped, so the map stayed non-empty, the empty-map guard in `execute()` never fired, and every responsive override for that viewport was lost in the migrated content. Malformed pairs are now rejected loudly; empty pairs from a stray comma are still tolerated.
- **Migration deprecation notices named a replacement that does not exist** — the three reader notices pointed callers at `readElements()` (no such method) and at private prefetch methods, so a project running with `SS_DEPRECATION_ENABLED` got an instruction it could not follow. Both the notice and the `@deprecated` tag now name the public replacements.
- `ContentColumns` migration guard: dead null arms removed and `is_numeric()` computed once, so the warning branch and the fallback cannot drift apart.

### Security

- **CSRF token now required per action, not per HTTP verb** — `GridController::init()` only checked the token for non-GET requests, but the verb-bound `$url_handlers` are not the only route to these actions: `RequestHandler::findAction()` falls back to `Controller`'s verb-agnostic `$Action//$ID/$OtherID` rule, which resolves any `$allowed_actions` entry from the first URL segment. Since `apiDelete()` and `apiResetGridSettingsOverrides()` read their input from query vars, `GET /admin/grid/apiDelete?type=element&id=5` archived the element with no token check at all (verified as a 204 before the fix). The check moved to `handleAction()`, the chokepoint where the resolved action name is known, and requires a token for every action outside an explicit read-only allowlist.
- **Migration build tasks are CLI-only** — `/dev/tasks` carries no CSRF token and `HttpRequestInput` populates task options straight from request vars, so `GET /dev/tasks/migrate-grid?…&force=1` ran an irreversible mass write across every eligible page with the interactive confirmation bypassed — reachable for holders of the inherited `BUILDTASK_CAN_RUN` permission, or via CSRF against an admin. `can_run_in_browser` is now `false`.
- **Dev Docker stack binds to loopback** — the web port was published on all interfaces while the container runs with `SS_ENVIRONMENT_TYPE=dev`, exposing the whole unauthenticated `/dev/*` surface (including the browser-runnable build tasks and the E2E fixture endpoint, which wipes and reseeds data) to any network the developer's machine was attached to; Docker's iptables rules bypass most host firewalls. The MySQL port was likewise published everywhere with fixed dev credentials, and the `silverstripe` user held `ALL PRIVILEGES ON *.*` from any host. Both ports now publish on `127.0.0.1` only, and the grant is scoped to `ss_tmpdb_*` and `silverstripe*` instead of `*.*` (which also carried global `FILE`/`PROCESS`/`SHUTDOWN`/`CREATE USER`).
- **Third-party GitHub Actions pinned to commit SHAs** — all seven were tag-pinned while three jobs hand them secrets (`DOCKERHUB_TOKEN` with org access, and a `GITHUB_TOKEN` with `checks: write`). A tag is mutable, so a compromised action repository can repoint it at code running with the job's environment. Dependabot's `github-actions` ecosystem keeps the SHA pins current; first-party `actions/*` stay on tags.
- **`Bash(docker compose:*)` narrowed in the committed Claude Code permission list** — it auto-approved *any* compose invocation, including one pointing at an attacker-authored compose file that bind-mounts the host root, from an allowlist every clone inherits. Scoped to the `docker compose -f .docker/compose.yml` prefix the project's own tooling uses. The stale `Bash(make *)` entry (the repo has no Makefile) is removed.
- **Three dev-only DoS advisories cleared** — all in the mutation-testing and linting toolchains, none of which reach the published bundle. `npm audit` reports 0 vulnerabilities.
  - `qs` forced to >= 6.15.2 via an npm `override`: `typed-rest-client` pins it to 6.15.1 exactly, pulling in a remotely triggerable DoS in `qs.stringify` ([GHSA-q8mj-m7cp-5q26](https://github.com/advisories/GHSA-q8mj-m7cp-5q26), CVE-2026-8723).
  - `js-yaml` 4.3.0 → 4.3.1 (quadratic CPU consumption in `!!omap` resolution, [GHSA-5p4m-2wfm-xmqj](https://github.com/advisories/GHSA-5p4m-2wfm-xmqj)), reached through `stylelint` → `cosmiconfig`. The module's own direct dependency is already on the 5.x line and was never affected.
  - `brace-expansion` 5.0.7 → 5.0.9 (unbounded expansion length and unbounded intermediate arrays, [GHSA-mh99-v99m-4gvg](https://github.com/advisories/GHSA-mh99-v99m-4gvg) / [GHSA-rgw5-rvv9-x895](https://github.com/advisories/GHSA-rgw5-rvv9-x895)), reached through `@stryker-mutator/core` → `minimatch`.

  The latter two needed only a lock refresh — both patched versions already satisfy the ranges their dependents declare — so no `overrides` entry carries them.

### Performance

- **Tree reads no longer N+1 on version numbers** — `GridNodeMapper`'s per-node status and permission checks resolve through `Versioned::get_versionnumber_by_stage()`, which issues one query per element per stage on a cache miss (~2 queries per element on every tree read), hidden behind the repository's batch loading. `buildViewableTree()` now batch-fills the cache with `prepopulateVersionNumberCache()`: all `GridElement` subclasses share one base table, so two queries cover the whole tree.
- **Grid Elements report loads elements once** — `sourceRecords()` loaded the full element table twice and then triggered recursive `Parent()` fetches per row three times over (the row loop, the Title column's `getCMSEditLink()`, and each breadcrumb segment) — O(3 × N × depth) queries while a complete in-memory index sat unused. The index is now the single row source, every polymorphic `Parent` component is seeded from it, and owning pages are batch-loaded in one query.
- **`allowedTypes` serialised once per container type** — see the wire-format change under Changed.
- **Draft tree query gets a 30s `staleTime`** — the tree query used TanStack's default of 0, so every window refocus and remount refetched (and rebuilt server-side) the whole tree even when nothing had changed, and CMS editors tab in and out constantly. Every mutation invalidates the query explicitly and invalidation overrides `staleTime`, so only redundant refetches are suppressed.
- **Drag-and-drop hot path** — collision detection now tracks the best candidate while iterating and returns at most one collision (dnd-kit only ever consumes `collisions[0]`); composite draggable IDs are parsed through one cache shared by the collision filters and the drag handlers; `applyReorder` takes caller-provided lookup maps instead of rebuilding them before its own no-op check, so a hover on an unchanged slot is walk-free; and `MeasuringStrategy.Always` is dropped for the default `WhileDragging` (the strategy is only consulted when *not* dragging, so `Always` only added idle-time re-measures of every droppable on each tree change).
- **CMS bridge observers no longer scan the document** — the preview-bridge observer watches `document.body` and ran a full-document `querySelector` on every mutation batch: every React commit during a drag on grid pages, and every DOM mutation anywhere in the CMS on every *other* admin page, indefinitely, since the bundle loads admin-wide. Both steady states are now scan-free, and the Pjax fallback observer skips records originating inside an already-mounted editor.
- **Client-side memoisation** — the CMS section lookup and the grid-settings width/offset option arrays (including their i18n label lookups) are cached on the identity of the config object the CMS bootstraps once per admin page load, and `useViewportOverrideCounts`' select is hoisted to module scope so the `countOverrides` tree walk no longer re-runs on every consumer render.

### Dependencies

- npm `overrides`: `qs` ^6.15.2; transitive `js-yaml` 4.3.0 → 4.3.1 and `brace-expansion` 5.0.7 → 5.0.9 refreshed in the lock (see Security)
- `@tanstack/react-query` 5.101.2 → 5.101.4
- `@biomejs/biome` 2.5.2 → 2.5.8 (2.5.3, 2.5.4 and 2.5.6 held; see Developer Experience)
- `@playwright/test` 1.61.1 → 1.62.1
- `@testing-library/jest-dom` 6.9.1 → 7.0.0
- `@testing-library/user-event` 14.6.1 → 14.6.3
- `@types/node` 26.1.0 → 26.2.0
- `@vitejs/plugin-react` 6.0.3 → 6.0.5
- `js-yaml` 5.2.1 → 5.2.3
- `jsdom` 29.1.1 → 30.0.1
- Stylelint 17.14.0 → 17.14.1
- `tailwindcss` / `@tailwindcss/cli` 4.3.2 → 4.3.3
- Vite 8.1.3 → 8.2.1
- Container QA pins: PHPStan 2.2.1 → 2.2.5, `cambis/silverstan` 2.1.9 → 2.2.0, PHPUnit 11.5.55 → 11.5.56, `infection/infection` 0.32.7 → 0.34.0 (the container had drifted below the module's own `^0.34` constraint)
- GitHub Actions: `actions/checkout` 4 → 7, `actions/setup-node` 4 → 7, `actions/upload-artifact` 4 → 7, `actions/cache` 4 → 6, `dorny/test-reporter` 1 → 3, `arduino/setup-task` 2 → 3, `docker/login-action` 3 → 4.6.0, `ramsey/composer-install` 3 → 4
- Held back deliberately: TypeScript 7 (unsupported; the major is now Dependabot-ignored so 6.x patches keep flowing), `tomasvotruba/type-coverage` 2.2.2 (requires PHP ^8.4 against this module's ^8.3 floor), PHPUnit 13 (`silverstripe/framework` and `admin` still test on ^11.3)

### Developer Experience

- **Mutation coverage hardened: 152 escaped PHP mutants → 3; Covered Code MSI 92% → 99%** — the migration collaborators carried the largest gap (43 escaped mutants in `LivePublisher` alone: `writeToStage(LIVE)` and `markContainerPublished()` could be deleted wholesale without a failure). New tests cover the live-content overwrite and reconcile pass, stage-table resolution, the Fluent per-locale plan, `PageGridFlagWriter` defaults, `Transactional`'s commit/rollback/re-throw arms against a real connection, repository ordering and tie-breaks, and several skip-don't-stop loops whose `continue`/`break` were indistinguishable because the skipped item was last. Loose exception-message assertions were replaced with exact ones — `GridAdapterTest` matched `/viewport key/i`, which a *different* exception thrown later also satisfies, so every malformed-definition guard could have been removed without failing a test. Equivalent-mutant suppressions now carry their proof inline, `ignoreSourceCodeByRegex` entries written for multi-line nodes (which never matched, so they were silently inert) moved to line-scoped `ignore` entries, and the MSI thresholds were raised off the 90% floor. Note the Infection gate still runs only via `task mutate`, not in CI.
- **PHPUnit runs in random order and fails on risky/warning tests** — `beStrictAboutTestsThatDoNotTestAnything` only *marks* an assertion-less test risky, and PHPUnit 11 exits 0 on such a run. Enabling `executionOrder="random"` exposed nine order-dependent tests: seven classes wrote DataObjects while declaring neither `$fixture_file` nor `$usesDatabase` (`$extra_dataobjects` does **not** provision the temp DB), and one asserted an accidental page/element ID coincidence rather than the `(ParentID, ParentClass)` pair invariant.
- **`BlockMediaExtensionTest`'s extension swap poisoned the method cache** — a raw `Config::modify()` write on `extensions` does not invalidate `CustomMethods::$extra_methods`, so the swap rebound every `BlockMediaExtension` method to the test-only class for the rest of the process; under an unlucky order, 37 tests failed. The five embed tests moved onto `$illegal_extensions`/`$required_extensions`, which apply and reverse through `add_extension()`/`remove_extension()`.
- **Production and test TypeScript projects split** — `types` applies to every file in `include`, so listing `vitest/globals` in the single project made `assert`, `expect`, `vi` and `describe` type-resolve as free identifiers inside shipped code. `tsconfig.json` now covers production only; `tsconfig.test.json` extends it for tests and config entrypoints, and `npm run typecheck` runs both alongside the E2E project. `vite-plugin-dts` also stops emitting declarations for the type-test modules.
- **JS test suite hardened against surviving Stryker mutants**, with the remaining provably-equivalent survivors annotated inline with per-site justifications.
- **CI**: the Vitest step now runs with `--coverage`, enforcing the thresholds that previously existed only locally; the Bulma adapter joins the E2E matrix (it is the behaviourally distinct preset — per-viewport hides with no restore class, `desktop` default viewport — and had zero E2E coverage); Dependabot watches the `github-actions` ecosystem; and `php-qa` jobs fail after 20 minutes instead of riding out a bad runner.
- **`task qa` now runs the i18n check**, which the docs already claimed it did — a missing translation key or locale-parity gap previously passed locally and only failed in CI.
- **`useRovingPopup` shares the popup machinery between `ActionsMenu` and `GridSettingsPicker`** — each carried ~100 lines of the same open/close state, `aria-activedescendant` id scheme, focus and Escape effects, and arrow-key switch, so a keyboard or focus fix landing in one would have split a11y behaviour between two controls in the same toolbar. Each component keeps its own Enter/Space activation and `role=menu` vs `role=listbox` markup; the picker gains the out-of-range clamp the menu already had.
- **E2E specs assert third-party CMS markup by role and visible content** rather than internal class names (history viewer, `UploadField`, frontend media layout), and fixture-backed locators are pinned to exact known copy — a case-insensitive substring match can bind the wrong control and keeps passing after a label change that should have failed. State-dependent labels (Publish/Published, Save/Saved) are left loose by design.
- **`AdapterConfig` tests split by layer** — the unit tier keeps only adapter-independent logic (map keying asserted with a non-12 column count, so the loop's parametricity is proven), while a new integration test runs `fromAdapter()` against a real `TailwindAdapter` and asserts the actual CSS vocabulary. The previous stub-coupled assertions proved nothing about a real adapter.
- **PHP 8.5 forward-compat**: five tests discarded `#[\NoDiscard]` returns, which PHP 8.5 warns on even when the call throws — with `failOnWarning` on, that turned both 8.5 matrix legs red while reporting zero failures. The values are now bound (the `(void)` cast is 8.5-only syntax and a parse error on the 8.3 floor).
- **Dead frontend surface removed** — the two re-export barrels (`@/api`, `@/hooks`, both already drifted and imported by nothing) and eight exports that existed only for their own tests. Removed rather than deprecated: `package.json` declares no `main`/`exports`/`types` entry, so no consumer can import these module paths — the published artifact is the IIFE bundle. Dropping the barrels also brought the real `i18n/index.ts` helper into the coverage and mutation gates for the first time.
- **Adapter config read live instead of memoised** in the client — the cache bought nothing (the sibling `getOffsetOptions()` rebuilt its array per call anyway) but cost a `resetAdapterCache()` export reaching into three test files.
- **Comments that restate the code stripped** across `src/`, `client/src/` and `tests/` — signature-restating docblock summaries, box-drawing dividers, and historical commentary. PHPDoc tag lines, narrowing casts, suppression pragmas, and block-summary comments are untouched; PHP token streams verified identical modulo comments across all 62 changed files.
- **The Composer image in the Docker build is pinned to `composer:2`** instead of `latest`.
- **Documentation corrections** — `BlockMediaExtension` is opt-in (`backend.md` claimed in three places that the module applies it to `ContentElement` by default); the extension-points table lists all 12 `extend()` hooks, with the migration hooks naming the collaborator that fires them; the contributing and i18n guides state that rebuilt `client/dist` and `client/lang` output must be committed and attribute the untracked-file check to its real CI step; and the agent instructions correct the default-title mechanism, `GridAdapter`'s abstractness, doc link resolution, and the two contradictory override-strategy recipes.
- BSD-3-Clause license declared in `package.json`.

## [6.0.0-beta.2] - 2026-07-09

### Added

- **Grid Elements report shows a clickable Location trail** — the report's separate `Page` and `Last Edited` columns are replaced by a single Location breadcrumb (`page > section > row > …`), and the Title now links to the element itself. Ancestors resolve through an in-memory map built once per run, and the walk guards on `ParentClass` as well as `ParentID` so the shared page/element ID space cannot produce a false ancestor. Orphaned elements render a non-linked "Orphaned" trail.
- **Drag-and-drop resolves drop direction on the geometry-derived axis** — the before/after decision is made against the axis the container actually lays its children out on (measured from the rendered rects) instead of a hardcoded vertical axis, so dropping into a horizontal run of columns aims at the pointer's horizontal position.
- **`task seed-fixture`** — loads an E2E fixture into the dev database (`FIXTURE=<name>`, default `complex-page`; idempotent).

### Changed

- **BREAKING: `GridAdapterInterface::getVisibilityClasses()` split into `getHideClass()` / `getRestoreClass()`** — the old method returned a hide class bundled with a restore class for the positionally-next viewport, which forced the adapter to guess at sequencing it cannot see. Custom adapters implementing `GridAdapterInterface` directly must implement the two new methods; adapters that subclass `GridAdapter` need no change. The sequencing decision now lives in `ColumnClassResolver`, the only place that knows the per-viewport visibility run.
- **BREAKING: E2E fixture infrastructure moved to `wedevelopnl/silverstripe-e2e`** — `FixtureController`, `FixtureLoader`, `FixturePostAction`, and `FixtureResult` are removed from `src/Dev/`; fixture loading and the `/dev/e2e-fixtures` endpoint now come from the `wedevelopnl/silverstripe-e2e` dev dependency, and scaffold suppression is declared via `config_overrides` in `_config/dev.yml` rather than a bespoke extension. Projects referencing the removed classes must switch to the module's equivalents. Note the package is pinned in three places (`composer.json`, `.docker/app/composer.json`, `.docker/app/composer.fluent.json`) — bump them together.
- **Custom `SS_GRID_ADAPTER` FQCNs are validated against both adapter interfaces at boot** — `GridAdapterResolver` previously checked only `GridAdapterInterface`, so an adapter missing `ContentLayoutAdapterInterface` booted cleanly and failed later at render. Both are now required up front, with a precise error message.

### Fixed

- **Column visibility wrong across consecutive hidden viewports** — a column hidden at two consecutive viewports was re-shown at the second on cascade frameworks (Bootstrap, Tailwind), while Bulma's viewport-scoped hides under-hid the second viewport entirely. The hide class is now emitted once at the transition on cascade frameworks (and on every hidden viewport on per-viewport frameworks), with the restore emitted where visibility returns.
- **Sort collisions when appending to a mixed-class container** — `ensureSortSet()` late-static-bound its max-`Sort` query to the element's concrete subclass, so adding the first element of a new type to a column already holding others computed the max over an empty set and assigned a colliding `Sort`, dropping the element mid-list. The query now runs against the shared `GridElement` base list (and `Section::get()` for the zone-scoped override).
- **Server error messages swallowed by the CMS toast** — every `GridController` error path emits SilverStripe's `jsonError` envelope, but the frontend only read top-level `message`/`errorMessage` keys, so translated hierarchy and ownership validation messages were dropped and every failed mutation toasted a bare `API error 4xx:`.
- **Concurrent reorders could leave a stale tree cached** — nothing gated a new drag while a reorder mutation was in flight; two overlapping reorders could race such that a rollback re-applied a failed move. A drag that ends while another reorder is pending is now dropped (the item snaps back) and is immediately retryable.
- **Cross-container drop preview** — the preview now tracks the pointer, can reach every slot in the target container, no longer oscillates when anchored to its own slot, and is committed as shown instead of being re-resolved on drop. Same-container drops pre-position the dragged node in the pending tree.
- **Mutation errors presented twice** in the grid editor.
- **Hardcoded UI labels not translatable** — remaining hardcoded strings are routed through the translation layer, and drag-overlay counts use singular/plural message pairs.
- **Migration `--default-viewport` / `--viewport-map` accepted invalid input** — legacy `sizeFields` are keyed uppercase (`XS`…`XL`), so a lowercase `md` typo silently full-widthed every migrated column on a destructive run that the idempotency guard then blocked from re-running. Values are now normalised and rejected when outside the legacy set, both sides of an explicit `--viewport-map` pair are validated, and an empty derived map (e.g. Bulma's keys, which share no names with the legacy set) fails loudly.
- **Migration dry-run undercounted** — live-only elements are included in the preview, and empty legacy rows are dropped instead of migrating to column-less rows.
- Adapter `getWidthClass()` / `getOffsetClass()` accepting unknown viewport keys; vertical-alignment and padding class-map lookups unguarded.
- `ViewportConfig::fromArray()` accepting out-of-range widths and offsets.
- Dangling `After:` ordering references in the YAML config.
- Collapse-state persistence failures silently swallowed instead of logged.

### Security

- **`apiDuplicateTo` source gated on the owning page's `canEdit()`** — the endpoint authorized the source element via `canCreate()` only, which is page-independent. An editor could pass the id of an element on a page they cannot access, duplicate its subtree into their own page, and read the clone back via `apiReadTree`, disclosing restricted draft content.
- **Raw `ValidationException` detail no longer reaches the client** — framework exception detail is logged server-side; the client keeps the translated messages the domain validators compose.

### Performance

- Version-specific history trees are immutable server-side and are now marked never-stale, so stepping back through the history viewer reuses the cache instead of refetching. (Note: `staleTime` does not suppress a mutation's `invalidateQueries()` refetch — invalidation overrides it.)

### Dependencies

- Added `wedevelopnl/silverstripe-e2e` 0.1.2 (dev, E2E fixture infrastructure)
- Added `vitest-fail-on-console` ^0.10.1 (dev)
- Vite 8.1.0 → 8.1.3
- Vitest / `@vitest/coverage-v8` 4.1.9 → 4.1.10
- `@biomejs/biome` 2.5.1 → 2.5.2
- `@types/node` 26.0.1 → 26.1.0
- `js-yaml` 5.2.0 → 5.2.1

### Developer Experience

- **Vitest fails on unexpected console output** — expected noise is silenced explicitly, so a new warning or error surfaces as a test failure.
- **`npm run typecheck` covers the E2E tree** — `tests/E2E` is type-checked alongside the client source. Requires a host `composer install` first, since the Playwright client is imported from the host `vendor/`.
- E2E specs wrap their journey stages in `test.step` blocks, and drag helpers wait on preview stability rather than fixed timeouts.

## [6.0.0-beta.1] - 2026-07-01

### Added

- **`migrate-grid-with-fluent` task** — migrates legacy Elemental content per locale on Fluent sites. The legacy localisation model is auto-detected from database table shape (`BaseElement_Localised` ⇒ field-localised; `BaseElement.LocaleID` ⇒ isolated; neither ⇒ single-locale). Layout (column grouping, Size/Offset/Visibility) is derived from base rows and is locale-invariant; only content (Title, HTML, media text) differs per locale. Untranslated elements fall back to their base content rather than being omitted, matching Fluent's render-time behaviour. See [`docs/fluent.md`](docs/fluent.md).
- **`--stop-on-first-failure` option on the migration tasks** — abort the whole run on the first per-page failure instead of the default "continue and report a batch summary at the end" behaviour. The task now emits a per-page atomicity summary regardless.

### Changed

- **BREAKING: `migrate-grid-rows-to-sections` and `migrate-grid-rows-to-single-section` removed** — replaced by a single `migrate-grid` task with a `--strategy=sections|single-section` option (default `sections`). Update any CI scripts or runbooks that reference the old task segments. The plain `migrate-grid` task refuses to run when localised legacy tables are detected; use `migrate-grid-with-fluent` on Fluent sites instead.
- **BREAKING: database table names namespaced under a `WeDevelop_Grid_` prefix** — every DataObject table (`GridElement`, `Section`, `Row`, `Column`, `ContentElement`, and their `_Live`/`_Versions` variants) is renamed with a `WeDevelop_Grid_` vendor prefix to prevent collisions with other modules — the bare names are generic and `Column` is a SQL reserved word. No automated schema upgrade ships (alpha-stage): recreate the schema with `dev/build`. Any project-level raw SQL, custom reports, or fixtures referencing the old bare table names must be updated.
- **BREAKING: `BlockMediaExtension` is now opt-in; `ContentElement` ships lean** — the module no longer force-applies `BlockMediaExtension` to the shared `ContentElement` base, so a plain content block no longer physically carries 15 media columns plus two image FKs. `ContentElement` now ships HTML-only; projects that want the media/text pairing apply the extension to `ContentElement` (or their own content subclass) explicitly. Projects migrating legacy media data must opt the extension in first (or remap `FieldMapper::classNameMap` to their own media class) — see [`docs/migration.md`](docs/migration.md).
- **API `create`/`publish` endpoints consolidated** — `api/create` and `api/createContent` collapse into a single `POST api/create` that dispatches on whichever discriminator is present (`containerType` for a container, `className` for a content element); `api/publish` and `api/unpublish` collapse into `PATCH api/setPublished` (`published: true` publishes recursively, `published: false` unpublishes). Any custom API consumer must update its routes and payloads; the shipped frontend already uses the unified endpoints.
- **Runtime API validation migrated from Zod to Valibot** — API-boundary response validation is reimplemented with Valibot, and the `zod` dependency (re-added in `6.0.0-alpha.6`) is dropped again. Validation behaviour and the API-boundary-only scope are unchanged.
- **Media alignment / ratio / position stored as native DB enums** — `VerticalAlignment`, `MediaRatio`, and `MediaPosition` change from `Varchar` to native DB `Enum` columns, so the database itself — not just app-side validation — rejects out-of-range values. Recreate the schema with `dev/build`.
- **Migration internals decomposed — extension hooks moved off `GridMigrationService`** — `updateClassNameMapping` and `updateElementFieldMapping` now fire from `DraftHierarchyWriter`, and `updateLegacyElements` from `LegacyDataReader` (the reader facade). Projects with extensions targeting these migration hooks must register them on the class that now fires the hook, not on `GridMigrationService`.
- **`Result`-returning service APIs marked `#[NoDiscard]`** — enforced via a dedicated PHP 8.5 PHPStan pass (`task analyse-php85`). Ignoring a returned `Result` (or `Transactional::run()`) now surfaces as a static-analysis error rather than a silently-dropped outcome.
- **Grid editor blocks split into chrome + editable/readonly variants** — each block (`ElementCard`, `ColumnBlock`, `RowBlock`, `SectionBlock`) is now a presentational `*Chrome` plus an `Editable*`/`Readonly*` variant; editor mode is decided once at the root instead of per-node. `ReadonlyContext` is retired. No public API or rendered output changes for integrators.
- **i18n key renamed: the four `*.MODIFIED_LABEL` keys collapse into one `WeDevelopGrid.ModifiedIndicator.LABEL`** — `WeDevelopGrid.ColumnBlock.MODIFIED_LABEL`, `WeDevelopGrid.ElementCard.MODIFIED_LABEL`, `WeDevelopGrid.RowBlock.MODIFIED_LABEL`, and `WeDevelopGrid.SectionBlock.MODIFIED_LABEL` (shipped in `6.0.0-alpha.6`) are replaced by a single `WeDevelopGrid.ModifiedIndicator.LABEL`. The bundled `en`/`nl` text is unchanged, so default output is identical — but any project that overrode one of the four old JS i18n keys must move that override to the new key, or it will silently stop applying.
- **Build tooling migrated from `make` to [Task](https://taskfile.dev)** — the `Makefile` is replaced by `Taskfile.yml`. Run `task <name>` (e.g. `task up`, `task qa`, `task test`); the target names are unchanged. Contributors must install Task (`brew install go-task/tap/go-task`); CI installs it via `arduino/setup-task`. The QA suite now runs its checks in parallel through Task's `deps` instead of `make -j8`.

### Fixed

- **Migration tasks aborted under `sake`** — `--force` no longer claims the `-f` short flag. `sake` registers a global `--flush` with the `-f` shortcut, so the migration task's own `-f` made Symfony Console throw `An option with shortcut "f" already exists` and every `sake dev/tasks/migrate-grid-rows-to-sections` (and `…-single-section`) invocation aborted before running. Use the long `--force` flag for non-interactive runs.
- **Migration robustness** — the Fluent task now preflight-fails when no default locale resolves or the Fluent config is ambiguous (before any destructive write); a live `Column` width is reconciled from the live element's `Size` instead of the draft value; non-numeric `ContentColumns` and legacy media columns absent from the schema now warn instead of silently resetting; per-page failures log the exception trace plus page/area context; and rollback is `Throwable`-safe with de-duplicated section creation.
- Adapter `enabled_viewports` not resolved in breakpoint order.
- Auto-scaffold guard reading a stale children collection instead of re-querying, which could skip scaffolding.
- DnD: stale `overRectRef` not cleared when entering the pending path, mis-aiming some cross-container drops.
- `acceptableContainers` query cache not invalidated after an element create.
- `GridNode` leaf invariant and `ColumnClassResolver` viewport guard tightened against malformed input.

### Security

- **Malicious `editLink` URL schemes rejected** — `javascript:`, `data:`, and protocol-relative `editLink` values are now rejected at the API validation boundary.
- **Create endpoints gated on `canCreate()`** — the element-create endpoints now check the target element's `canCreate()` permission before writing.
- **CI token permissions tightened** — a restrictive top-level `permissions: contents: read` plus explicit per-job grants resolve code-scanning and Dependabot alerts on the workflow's default `GITHUB_TOKEN`.

### Performance

- Composite `(ParentClass, ParentID, Sort)` index replaces the low-value single-column `Sort` index — one read now serves both the polymorphic-parent `WHERE` and the `Sort` ordering used by every child fetch, sort assignment, default-title count, and scaffold guard.

### Dependencies

- `zod` removed; `valibot` ^1.4.2 added (API-boundary validation)
- Node engine `>=24` → `>=26` (pinned to `26.4.0` in `.nvmrc`)
- `@tanstack/react-query` 5.100.14 → 5.101.2
- `@biomejs/biome` 2.5.0 → 2.5.1
- `@playwright/test` 1.60.0 → 1.61.1
- `@vitejs/plugin-react` 6.0.2 → 6.0.3
- `@vitest/coverage-v8` 4.1.8 → 4.1.9
- Vitest 4.1.8 → 4.1.9
- Vite 8.0.16 → 8.1.0
- `vite-plugin-dts` 5.0.2 → 5.0.3
- `@types/node` 25.9.3 → 26.0.1
- `js-yaml` 4.2.0 → 5.2.0 (adapted `check-i18n-parity` to named exports)
- Stylelint 17.13.0 → 17.14.0
- Added `tailwindcss` / `@tailwindcss/cli` ^4.3.2 (dev, testbed stylesheet generation)
- `infection/infection` ^0.33 → ^0.34

### Developer Experience

- **Migration service decomposed** — `GridMigrationService` split into focused collaborators (`DraftHierarchyWriter`, `LivePublisher`, `PageGridFlagWriter`, `LegacyPageDiscovery`, `LegacyElementReader` behind the `LegacyDataReader` facade), a `MigrationIdMap` value object, and a `LegacyElementSource` interface; `migratePage` is split into draft/publish stages wrapped in `withTransaction`, with companion reads batched and `table_list`/`field_list` lookups memoised
- **JS/TS source relocated under `client/src/js/`** — build and config repointed; the `@` alias now maps to `client/src/js`
- **Testbed made adapter-aware** — Tailwind and Bulma testbed stylesheets are vendored (Tailwind generated via the pinned `@tailwindcss/cli`), the entrypoint symlinks `grid-framework.css` to the active adapter, and `.docker/env.sh` now seeds `SS_GRID_ADAPTER=tailwind` for first-run dev / non-matrix CI
- **`AdapterConfig` array shape replaced with a value object** — the adapter configuration payload is a typed value object instead of a loose array
- **New Task commands** — `task analyse-php85` (forward-compat PHPStan pass pinned to PHP 8.5) and `task coverage-check` (enforce the 90% PHP coverage floor)
- **CI hardening** — Docker Hub authentication, buildx GHA layer caching, and `mirror.gcr.io`-routed pulls to dodge registry rate limits; PHP tests run in a non-Fluent env alongside the Fluent env; Playwright apt deps skipped on a browser-cache hit
- **Test-suite hardening** — migration characterization/golden-master gates, `#[DataProvider]`-consolidated providers, Stryker (JS) mutant ignores centralised with thresholds aligned, and `testXxx()` naming applied across suites

## [6.0.0-alpha.6] - 2026-06-15

### Added

- **Grid editor visual redesign** — the CMS grid editor is restyled end to end. Adds a base design-token layer, styled Section/Row/Column blocks and element cards, a styled viewport-switcher toolbar, and styled popovers, dialogs, and drag overlay. The editor gains a dedicated shell with a Grid-area header and positioned add buttons; the per-element kebab menu is replaced by a 6-icon element toolbar, and the "Add column" bar becomes "+" insert squares
- **CMS preview viewport sync** — the CMS preview pane width now follows the editor's active viewport. A viewport selector mounts into the preview toolbar (piggy-backing on the vendor toolbar) and an `activeViewport` pub-sub store keeps editor and preview in sync
- **Per-viewport `min_width`** — `viewport_definitions` carries a `min_width` per entry, exposed on the `Viewport` value object, serialised into the adapter config, and surfaced to the frontend via `ViewportConfig.minWidth`. A `forMalformedViewportDefinition` exception factory guards malformed entries
- **`ContentElement::getSummary()`** — content elements ship a default summary derived from their HTML field, surfaced on grid editor cards so integrators get a meaningful preview label without custom code. See [`docs`](docs) for the integrator example
- **Insert element before first sibling** — the API and the "+" insert squares allow creating an element at the start of a container, not just appended
- **Collapse/expand-all toggle** — the Grid-area header button toggles between collapsing and expanding all containers
- **Element history toolbar button** — wired to open the CMS version-history tab for the element
- **API responses validated with Zod at the boundary** — runtime validation of API responses is reintroduced via Zod, scoped to the API boundary only (alpha.3 had removed Zod from the frontend runtime entirely). PHP empty-array maps are coerced to objects so they parse correctly

### Changed

- **`GridPageExtension` and the per-page editor toggle are now opt-in** — the extension is no longer auto-applied to every page; projects enable the grid editor per page type explicitly
- **Adapter selection requires the `SS_GRID_ADAPTER` env var** — the active adapter is selected via `SS_GRID_ADAPTER`, which accepts a bundled preset name or the FQCN of a custom adapter; unset/empty/invalid values throw at container boot (see the Grid Adapter System docs)
- **Element mutation unified via `ElementPlacementService`** — reorder, insert, and placement now flow through a single service; `GridTreeBuilder` is split into a builder and a walker, and tree-walk helpers moved to private controller methods
- **Auto-scaffolding consolidated in `GridElement::onAfterWrite()`** — the child class to scaffold is derived from `ContainerType` rather than per-subclass logic
- **Single-target mutations migrated from bare IDs to `NodeRef`** — completing the `NodeRef` identity migration across the frontend mutation layer; the redundant `id` field is dropped from `BaseFields`
- **`ElementStatus` shipped precomputed** — the API ships a precomputed `ElementStatus` instead of raw `StatusFlags` for the client to assemble
- **`GridSettings` serialisation inlined via `JsonSerializable`** — the value objects serialise themselves at the storage boundary; the standalone serializer utility statics are removed
- **Editor blocks styled via BEM classes and a `data-react-mount` attribute** — component styling is decoupled from `data-testid` selectors, and mount detection (entwine + CMS preview bridge) switches to a dedicated `data-react-mount` attribute

### Fixed

- `can*` permission checks not honouring `extendedCan`, ignoring extension-provided permission decisions
- Multi-element writes not wrapped in a database transaction, risking partial state on failure; grid settings override strategy now resolved via DI
- Mutation lookups not pinned to the DRAFT stage, risking reads against the wrong stage
- `DBGridSettings` read-path overrides asymmetry; zero-width settings no longer dropped, and malformed writes are logged rather than silently suppressed
- Hierarchy validation messages not localised, lacking an explicit error code, and missing a column-offset guard
- Migration: silent skip on a missing shared-element record (now fails loud), inconsistent sort across stages, ungrouped live-only layout, implicit visibility, and a hardcoded `UseGrid` table name (now resolved dynamically)
- `BlockMediaExtension` media parsing, embed error handling, and `auto_scaffold` scoping hardened against malformed input
- Frontend: section list not memoised, keyboard a11y gaps, viewport schema accepting out-of-bounds values, destination tree not invalidated after a cross-container move, and the error channel left untyped
- CMS preview bridge not surviving CMS content-area swaps (save/publish Pjax) and not actually rescaling the preview
- Element actions toolbar missing its ARIA role and label
- Editor visuals: row card chrome and modified-state wiring, element card underlining its header on hover, between-column insert handle off-centre in offset gutters, "Add row / Add section" button outline, and column width/offset layout in row columns
- Cross-container drops mis-aimed with the larger redesigned blocks
- `getCMSFields` manipulations not wrapped in `beforeUpdateCMSFields`
- Dev fixture reset not scoped to fixture page classes, allowing it to touch real pages

### Performance

- Dialogs mounted only while open, with `content-visibility` applied to off-screen sections
- Tree leaves memoised and their props stabilised to cut editor re-renders
- DnD per-frame linear scans replaced with O(1) map lookups

### Dependencies

- `@tanstack/react-query` 5.99 → 5.100.14
- `zod` ^4.4.3 (re-added, scoped to the API boundary)
- `@biomejs/biome` 2.4 → 2.5.0
- `@playwright/test` 1.59.1 → 1.60.0
- `@stryker-mutator/typescript-checker` 9.5 → 9.6.1
- `@stryker-mutator/vitest-runner` 9.5 → 9.6.1
- `@vitejs/plugin-react` 6.0.1 → 6.0.2
- `@vitest/coverage-v8` 4.1.2 → 4.1.8
- `@types/node` 25.6 → 25.9.3
- TypeScript 6.0.2 → 6.0.3
- Vite 8.0.8 → 8.0.16
- `vite-plugin-dts` 4.5.4 → 5.0.2
- Vitest 4.1.4 → 4.1.8
- jsdom 29.0.2 → 29.1.1
- sass-embedded 1.99 → 1.100.0
- Stylelint 17.8 → 17.13.0
- `js-yaml` 4.1.1 → 4.2.0
- `infection/infection` ^0.32 → ^0.33
- `wedevelopnl/silverstripe-media-field` ^6.0 → ^6.0.0-rc3

### Developer Experience

- **Stricter Biome config** — Biome lint/format scope expanded from `client/src/` to the whole repo, and `vite build` added to `npm run qa` to gate compile errors and stale `dist` output
- **CI hardening** — Rector dry-run enforced as a static-analysis gate, PHPStan run once across the supported PHP range, the E2E suite run as a matrix across the Bootstrap and Tailwind adapters, and the Node major version asserted against `.nvmrc` before the QA diff check
- **Mutation testing hardened** — PHP Infection score raised from 87% to 92% with behavioural tests and centrally-documented equivalent-mutant ignores; escaped Stryker (JS) mutants killed and smelly inline suppressions removed
- **E2E discipline pass** — specs refactored to one user journey per `describe`, hardcoded waits and class-based selectors removed in favour of visible-state and role/test-id locators, and specs made adapter-agnostic
- **Vitest suite runs under React StrictMode** to surface unsafe effects
- **`type-coverage` 2.2 adopted**, dropping obsolete `paramTypeCoverage` ignores
- **Documentation overhaul** — README refocused as an entry point with a separate contributing guide; new integrator guides for custom elements, templates, and i18n; an E2E fixture protocol guide; and refreshed architecture docs for `ElementPlacementService`, the DnD `NodeRef` identity model, and grid-settings serialisation

## [6.0.0-alpha.5] - 2026-04-16

### Added

- **Full internationalisation (i18n)** — all user-facing strings in both PHP and React are now translatable via SilverStripe's `_t()` / `ss.i18n._t()` system. Ships with complete English and Dutch (`nl`) translations for PHP (`lang/en.yml`, `lang/nl.yml`) and JavaScript (`client/lang/src/en.json`, `client/lang/src/nl.json`). Includes a JS key collector script, EN/NL parity check in CI, and `ValidationError` objects now carry translation metadata
- **Version history viewer** — grid elements show a version history tab on their detail forms via `GridAwareVersionFormFactory`. The grid editor renders in readonly mode when viewing a historical version, with all interactive controls (drag handles, action menus, add-child buttons) hidden. Backed by version-aware tree loading in `GridController` and a `ReadonlyContext` propagated through the component tree
- **Per-page grid editor toggle** — pages can switch between the grid editor and the standard content editor via `GridPageExtension`, allowing mixed content strategies within a single site
- **`NodeRef` and `NodeType` identity model** — collision-free node identity using a `NodeType` enum + record ID pair (`NodeRef`), replacing raw integer IDs across the full stack (API responses, frontend state, query keys, DnD system). Eliminates the polymorphic parent ID collision risk between pages and elements
- **GitHub Actions CI workflow** — PHP QA (PHPStan + test coverage), JS QA (Biome + Stylelint + typecheck + Vitest), E2E tests (Playwright on Chromium), and i18n parity checks run on every push and PR

### Changed

- **oxlint replaced with Biome** — JS/TS linting and formatting now use Biome (`biome.json`) instead of oxlint, with `format:check` added to the QA pipeline and a11y rules raised to error severity
- **`useTreeEnrichment` hook replaced with collapse-state context** — collapse state management extracted into a dedicated `useCollapseState` hook and context, removing the enrichment layer
- **Block components split into editable/readonly variants** — `SectionBlock`, `RowBlock`, `ColumnBlock`, and `ElementCard` render distinct editable vs readonly component trees based on `ReadonlyContext`
- **Element content preview removed from grid editor** — grid cards no longer render inline content previews, simplifying the editor UI
- **API versioning moved to path parameter** — version identifier sent as a URL path segment instead of a query string parameter
- **Template rendering uses `data-element` attributes** — element type identification in templates switched from CSS classes to `data-element` attributes; holder class generation consolidated via `getHolderClasses()`
- **Section template wraps content in container div** — `Section_holder.ss` now wraps its children in a container `<div>` for consistent layout control
- **`GridEditorField` switched to `FormField` base** — replaced `GridField` parent with `FormField`, adding `schemaComponent` for React FormBuilder rendering and Injector registration via `GridEditorField` wrapper component
- **Typed `ValidationErrorCode` enum** — validation errors use a dedicated enum instead of raw strings, improving error handling consistency

### Fixed

- `findByParents` repository query not pair-matching `ParentClass` + `ParentID`, allowing false matches across polymorphic parent types
- `ReorderValidator` same-parent shortcut not comparing `ParentClass`, allowing invalid cross-type reorders to bypass validation
- Section/Row auto-scaffold not wrapped in a database transaction, risking partial tree creation on failure
- Zero and negative column widths accepted by grid settings validation
- `DBGridSettings` treating zero-width JSON payloads as valid instead of null
- `GridSettings` serializer not validating required keys in JSON, accepting malformed payloads
- Bulma adapter emitting incorrect `is-hidden` utility classes for visibility toggling
- Missing `aspect_ratio_classes` mapping in adapter silently returning empty string instead of throwing
- `ContentLayoutAdapterInterface` not bound to `GridAdapterInterface` singleton in DI config
- Grid editor not mounting in Pjax-loaded CMS forms — switched from entwine `onmatch` to `MutationObserver`
- `ElementCard` rendered as `<div>` instead of `<a>`, breaking link semantics and keyboard navigation
- Roving focus and focus restoration broken in listbox and menu widgets
- Column header text overflowing card at narrow widths
- `DuplicateToDialog` back button not skipping auto-advanced zone step
- Mutation error toasts inconsistent across publish/unpublish actions
- Reorder query cache invalidated on failure, causing rollback flicker
- `DELETE` requests sending parameters as JSON body instead of query string
- Fixture reset endpoint missing `confirm=1` guard, allowing accidental resets
- `Result` template type not marked as covariant
- Interactive elements inside `ElementCard` anchor not calling `preventDefault`, causing unintended navigation

### Performance

- Playwright browser binaries cached in CI for faster E2E runs

### Dependencies

- `@tanstack/react-query` 5.96 → 5.99
- Vite 8.0.7 → 8.0.8
- Vitest 4.1.3 → 4.1.4
- Stylelint 17.6 → 17.8
- `@types/node` 25.5 → 25.6
- `@stryker-mutator/vitest-runner` 9.5 → 9.6
- `@stryker-mutator/typescript-checker` 9.5 → 9.6
- `@biomejs/biome` 2.4 (new, replaces `oxlint`)
- Removed `oxlint`
- Added `js-yaml` ^4.1 (dev, for i18n parity script)

### Developer Experience

- **Biome as unified JS/TS linter + formatter** — replaces oxlint; `npm run format` / `format:check` added; `biome.json` configured with a11y rules at error severity and `noNonNullAssertion` disabled for test files
- **i18n CI pipeline** — `npm run i18n:check` validates JS key collection (dry-run) and EN/NL translation parity; integrated into `npm run qa` and `make qa`
- **`make qa` parallelised and reporting improved** — parallel execution fixed and progress output added
- **E2E test coverage expanded** — new specs for version history readonly grid, viewport cascade overrides, and validation error display; media-elements flake stabilised via Chosen jQuery helper
- **Frontend test rewrite for NodeRef identity** — all frontend tests updated to use `NodeRef`/`NodeKey` model; `enrichedFactories` removed in favour of unified `factories.ts`
- **Bridge test coverage** — new unit tests for Injector, entwine, and `gridSettingsField` bridges
- **Fluent test coverage** — `GridAwareDeleteLocalisationPolicy` delete lifecycle covered

## [6.0.0-alpha.4] - 2026-04-09

### Added

- **SS5 → SS6 Elemental migration tool** — `MigrateRowsToSectionsTask` and `MigrateRowsToSingleSectionTask` BuildTasks migrate legacy `wedevelopnl/silverstripe-elemental-grid` (and plain `dnadesign/silverstripe-elemental`) content into the new Section→Row→Column hierarchy. Two row-mapping strategies (`RowPerSection`, `AllRowsInSection`), `FieldMapper` for grid settings / media fields / class names (with invalid-value clamping and a cross-framework lookup table), `LegacyDataReader` for raw SQL reads against legacy tables with schema discovery, `ElementGrouper` for row-boundary splitting, and `GridMigrationService` orchestrating the full flow. Preserves live-specific content, requires explicit confirmation before destructive runs, and ships with a 7-scenario acceptance test suite covering cross-framework (Bootstrap → Tailwind) and custom-element migrations. See [`docs/migration.md`](docs/migration.md)
- **Extension hook for FieldMapper lookup tables** — projects can customise the class name lookup used during migration via a standard SilverStripe extension point, enabling bespoke element class mapping without subclassing
- **Fluent localisation support** — opt-in multi-locale grid editing via `FluentGridPageExtension` and `GridAwareDeleteLocalisationPolicy`. Elements are isolated per locale, with auto-scaffolding inheriting the active locale, and support for Fluent's copy-to-locale and clear-from-locale actions. Adds `tractorcow/silverstripe-fluent` as a `suggest` dependency, a dedicated `fluent` Docker service, and a `make test-fluent` target. See [`docs/fluent.md`](docs/fluent.md)
- **Bulk reset of viewport overrides** — a reset action on the viewport switcher clears all per-viewport overrides for the current column in one call. Backed by `ResetGridSettingsOverridesRequest`, the `useResetOverridesAction` hook, and a dedicated API endpoint
- **Automatic CMS preview refresh** — the CMS preview pane now refreshes automatically after any grid mutation, eliminating stale previews after add/edit/reorder/archive
- **`GridElementService` and `GridSettingsService`** — business logic extracted from `GridController` into dedicated, testable services
- **`GridNodeMapper` service** — element-to-`GridNode` DTO conversion extracted from `GridTreeBuilder`
- **`GridSettingsSerializer` service** — dedicated serialisation layer for `DBGridSettings` read/write

### Changed

- **`AbstractGridAdapter` replaced with a single config-driven `GridAdapter`** — the abstract adapter hierarchy is gone. `GridAdapter` is now a concrete class that reads everything (CSS format strings, class maps, scalar values) from `Configurable` statics, and `BootstrapAdapter` / `TailwindAdapter` / `BulmaAdapter` are zero-method subclasses declaring only `private static` property overrides. Configuration is resolved on demand, eliminating instance property duplication. The `ContentLayoutAdapter` class and `ContentLayoutClassMap` value object are folded into `GridAdapter` directly
- **`GridController` slimmed down** — the controller is now a thin HTTP adapter; validation, orchestration, and persistence live in `GridElementService`, `GridSettingsService`, `RequestBodyParser`, and `TitleGenerator`
- **Ownership validation errors map to HTTP 400** — previously surfaced as 500, now correctly classified as client errors
- **`OrmGridElementRepository.findByParents` query paths unified** — single code path for all parent lookups, removing duplicated query logic
- **Template rendering unified on `GridElement` base class** — per-subclass rendering duplication eliminated

### Fixed

- CMS preview pane not refreshing after grid mutations (stale preview state)

### Dependencies

- `@tanstack/react-query` 5.95 → 5.96
- `@playwright/test` 1.58 → 1.59
- Vite 8.0.2 → 8.0.7
- Vitest 4.1.1 → 4.1.3
- `@vitest/coverage-v8` 4.1.1 → 4.1.2
- jsdom 29.0.1 → 29.0.2
- oxlint 1.57 → 1.59
- sass-embedded 1.98 → 1.99
- Stylelint 17.5 → 17.6
- `@types/node` 25.2 → 25.5
- Added `@testing-library/jest-dom` ^6.9 (dev)
- Added `tractorcow/silverstripe-fluent` as suggested (not required)

### Developer Experience

- **Frontend test suite redesigned** — tests co-located with source files (`client/src/utils/*.test.ts` next to `*.ts`) instead of a mirrored `client/src/tests/` tree, with proper isolation and shared infrastructure consolidated
- **Integration & functional test expansion** — new `FunctionalTest` coverage for `GridController` API endpoints, `FixtureController`, `GridElementReport`, `BlockMediaExtension`, and the `Dev/` fixture infrastructure; new `SapphireTest` integration suite alongside a pure unit suite with targeted refactorings for testability
- **Data-provider consolidation** — `GridTreeBuilderTest`, `RequestBodyParserTest`, `GridSettingsSerializerTest`, `GridSettingsResolverTest`, `FieldMapperTest`, and the migration strategy tests converted from one-method-per-case to `#[DataProvider]` tables
- Expanded README Development section into a full quick start

## [6.0.0-alpha.3] - 2026-03-25

### Added

- **Duplicate-to feature** — deep-copy any grid element to a different container, zone, or page via a multi-step dialog. Includes `apiDuplicateTo` endpoint with hierarchy validation, `DuplicateToRequest` value object, `DuplicateToDialog` React component, `acceptableContainers`/`zones`/`pages` GET endpoints, and E2E test coverage
- **`DBGridSettings` composite field** — `GridSettings` is now stored as a `DBComposite` (`DBGridSettings`) with dedicated `GridSettingsDefault` and `GridSettingsOverrides` database columns, replacing the single JSON Text column. Includes `GridSettingsFieldValidator` for field-level validation
- **`OverrideStrategy` enum** — configurable per-adapter override strategy (`isolated` or `cascade`) controlling how viewport overrides are resolved. Set via YAML `override_strategy` on the adapter class; defaults to `isolated`
- **`WriteResult` utility** — lightweight result wrapper for element write operations, replacing the heavier `ElementPersistenceService`

### Changed

- **GridSettings model replaced with intent-based default+overrides** — the sparse mobile-first cascade is replaced by an explicit `{ default, overrides }` model where the default holds base layout settings and overrides store only per-viewport deviations. `resolveViewportSettings` resolves effective settings by checking for an override then falling back to the default
- **`ElementPersistenceService` removed** — CRUD operations now use `WriteResult` directly, reducing indirection
- **`ReorderExecutor` and `ReorderService` merged into `ReorderService`** — the separate `ReorderExecutor` class and `ReorderExecutorInterface` are removed. `ReorderService` now handles both validation and execution directly, reducing indirection in the reorder pipeline
- **Zod removed from frontend runtime** — all Zod schemas replaced with plain TypeScript interfaces and type guards, eliminating the `zod` runtime dependency entirely
- **`ElementActions` extracted** — shared action menu component extracted from individual block components, reducing duplication
- **Grid hierarchy rules hardcoded in `ContainerType` enum** — `allowed_elements` / `disallowed_elements` / `can_be_root` moved from YAML config into `ContainerType`, making the hierarchy statically analysable

### Fixed

- Grid editor not spanning full width in CMS edit form
- Owning page not touched after grid element mutations (stale cache in CMS page list)
- Vite 8 IIFE bundle emitting `require()` for externalized React
- 346 false-positive lint warnings from dist output files
- SCSS module declaration and `.d.ts` output paths broken under TypeScript 6
- TS2882 warnings for SCSS imports during build

### Performance

- Upgraded Vite from 7.x to 8.x

### Dependencies

- TypeScript 5.9 → 6.0
- Vite 7.3 → 8.0
- `@vitejs/plugin-react` 5.2 → 6.0
- `@tanstack/react-query` 5.90 → 5.95
- jsdom 26.1 → 29.0
- oxlint 1.55 → 1.57
- Stylelint 17.4 → 17.5
- Vitest 4.1.0 → 4.1.1

### Developer Experience

- Dependabot configured for npm, Composer, and Docker dependencies
- `package-lock.json` committed for reproducible builds

## [6.0.0-alpha.2] - 2026-03-13

### Added

- **BlockMediaExtension** — opt-in extension for content elements that pairs media (image/video) with text in a responsive two-column layout. Supports aspect ratios, vertical alignment, media positioning, and per-framework CSS output via the content layout adapter system
- **Content layout adapter system** — `ContentLayoutAdapterInterface` + data-driven `ContentLayoutClassMap` for framework-specific content layout CSS (aspect ratios, ordering, padding, alignment). Each grid adapter provides its class map via `getContentLayoutClassMap()`
- **ColumnWidthPickerField** — visual column-width picker with illustrated layout previews for the BlockMediaExtension admin UI
- **TypeScript type declarations** shipped in `client/dist/types/` for downstream consumers
- `CONTRIBUTING.md` and `CODE_OF_CONDUCT.md`

### Changed

- **`GridAdapterConfiguration` trait replaced with `AbstractGridAdapter` base class** — custom adapters must now extend `AbstractGridAdapter` instead of using the trait. The base class handles viewport filtering, column count resolution, default viewport resolution, container max width, and visibility map generation. Adapter implementations are significantly simpler as a result
- **Per-framework content layout adapters consolidated** — `BootstrapContentLayoutAdapter`, `TailwindContentLayoutAdapter`, and `BulmaContentLayoutAdapter` replaced by a single `ContentLayoutAdapter` driven by `ContentLayoutClassMap` factory methods on each grid adapter
- **Custom JS field toggling replaced with `display-logic`** — BlockMediaExtension form field visibility now uses the `display-logic` SilverStripe module instead of custom entwine JS (`composer.json` gains `silverstripe/display-logic` dependency)
- `GridController` validation and request deserialization extracted into `RequestBodyParser` and `TitleGenerator` services
- `useDragAndDrop` hook decomposed into focused sub-hooks (`usePendingTree`, `resolveDropPlacement`)

### Fixed

- Cross-container drop direction incorrect during pending moves — pointer position was compared against viewport-relative `getBoundingClientRect()` instead of dnd-kit's coordinate system
- Cross-container drop at last position blocked when source container would be depleted
- `GridSettings` sparse cascade not preserving explicit user overrides that match the cascaded default
- PHPStan stub conflicts with Silverstan resolved
- ESM compatibility: replaced `__dirname` with `import.meta.url`

### Performance

- Migrated from `zod` to `zod/v4-mini` reducing validation library bundle size
- Externalized `react-dom` to avoid bundling it twice

### Developer Experience

- `make up` auto-generates `.docker/.env` if missing — no manual step needed
- `make qa` and `make qa-js` now run in parallel for faster feedback
- Testbed URL printed after `make up` completes
- PHP code coverage threshold raised from 69% to 90%
- Rector with `silverstripe-rector` added for automated refactoring

## [6.0.0-alpha.1] - 2026-03-10

Ground-up rewrite for SilverStripe 6. This is a new package (`wedevelopnl/silverstripe-grid`) that replaces the SS5 `wedevelopnl/silverstripe-elemental-grid` module with an independent architecture — no dependency on `dnadesign/silverstripe-elemental`.

### Added

#### Grid System
- Three-level container hierarchy: Section > Row > Column with strict validation
- `GridElement` abstract base class with polymorphic parent relationships (`ParentID` + `ParentClass`)
- `ContainerInterface` and `ContainerElementTrait` for shared container behavior
- `ContentElement` base class for leaf elements within columns
- Zone-scoped sections (e.g., `main`, `sidebar`) with independent sort order per zone
- Auto-scaffolding: creating a Section automatically produces the full Section > Row > Column tree
- Hierarchy validation at write time (`HierarchyValidationExtension`) and reorder time (`ReorderValidator`)
- Configurable element allowlists/blocklists per container type via YAML

#### Grid Adapters
- `GridAdapterInterface` contract for CSS framework abstraction (12 methods)
- `GridAdapterConfiguration` trait for YAML-configurable viewport filtering, column counts, and defaults
- Built-in adapters: Bootstrap 5, Tailwind CSS, and Bulma
- Sparse `GridSettings` with mobile-first cascade — only viewport overrides are stored
- Per-viewport column width, offset, and visibility controls

#### CMS Integration
- React-based grid editor with self-contained layout (no CSS framework required in CMS)
- Drag-and-drop reordering powered by dnd-kit with 3-tier collision detection
- Cross-container drag support with optimistic pending tree updates
- Collapsible containers with localStorage persistence
- Viewport switcher for previewing responsive layouts
- Element cards with publication state indicators
- Add-child buttons on all container types
- Element actions menu with archive action
- Clickable container titles linking to edit forms
- Title tag/class configuration on all grid elements
- Grid Settings tab on Column edit forms with per-viewport controls
- `GridElementReport` for listing all grid elements in CMS Reports

#### Backend Services
- `GridTreeBuilder` — builds the element tree for a page and zone
- `ElementPersistenceService` — CRUD operations returning `Result` objects
- `ReorderService` + `ReorderExecutor` — validates and executes element reordering
- `OrmGridElementRepository` — repository abstraction over SilverStripe ORM
- `Result<T>` pattern for validation flows (replaces exceptions for expected failures)
- `GridController` REST API with endpoints for tree reading, element CRUD, and reorder

#### Frontend
- React 18 + TypeScript 5.9 + Vite 7 build pipeline
- TanStack Query for data fetching with optimistic updates and cache invalidation
- Zod schemas for runtime validation of API responses
- SilverStripe CMS bridge via entwine and Injector
- SCSS styles with CSS variable theming

#### SilverStripe Templates
- `Section.ss`, `Row.ss`, `Column.ss` templates for frontend rendering
- Adapter-driven CSS class generation for rows, columns, containers, and visibility

#### Testing
- PHPUnit 11 test suite (unit + integration) running in Docker
- PHPStan level max with Silverstan and 100% type coverage
- Infection PHP mutation testing
- Vitest + React Testing Library frontend tests
- Stryker JS mutation testing
- Playwright E2E test infrastructure with HTTP-based fixture system
- E2E specs covering layout rendering, viewport switching, drag-and-drop, content editing, grid settings, and multi-zone support

#### Developer Experience
- Docker dev environment (Caddy + PHP + MySQL 8) with deterministic port assignment
- Makefile with targets for testing, coverage, static analysis, and mutation testing
- Pre-push QA gate hook

[6.0.0-beta.6]: https://github.com/wedevelopnl/silverstripe-grid/releases/tag/6.0.0-beta.6
[6.0.0-beta.5]: https://github.com/wedevelopnl/silverstripe-grid/releases/tag/6.0.0-beta.5
[6.0.0-beta.4]: https://github.com/wedevelopnl/silverstripe-grid/releases/tag/6.0.0-beta.4
[6.0.0-beta.3]: https://github.com/wedevelopnl/silverstripe-grid/releases/tag/6.0.0-beta.3
[6.0.0-beta.2]: https://github.com/wedevelopnl/silverstripe-grid/releases/tag/6.0.0-beta.2
[6.0.0-beta.1]: https://github.com/wedevelopnl/silverstripe-grid/releases/tag/6.0.0-beta.1
[6.0.0-alpha.6]: https://github.com/wedevelopnl/silverstripe-grid/releases/tag/6.0.0-alpha.6
[6.0.0-alpha.5]: https://github.com/wedevelopnl/silverstripe-grid/releases/tag/6.0.0-alpha.5
[6.0.0-alpha.4]: https://github.com/wedevelopnl/silverstripe-grid/releases/tag/6.0.0-alpha.4
[6.0.0-alpha.3]: https://github.com/wedevelopnl/silverstripe-grid/releases/tag/6.0.0-alpha.3
[6.0.0-alpha.2]: https://github.com/wedevelopnl/silverstripe-grid/releases/tag/6.0.0-alpha.2
[6.0.0-alpha.1]: https://github.com/wedevelopnl/silverstripe-grid/releases/tag/6.0.0-alpha.1
