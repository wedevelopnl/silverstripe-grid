<?php

declare(strict_types=1);

namespace WeDevelop\Grid\Tests\Functional\Dev;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use SilverStripe\Assets\Dev\TestAssetStore;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\FunctionalTest;
use SilverStripe\ORM\DataObject;
use SilverStripe\Versioned\Versioned;
use SilverStripe\View\Parsers\URLSegmentFilter;
use Symfony\Component\Yaml\Yaml;
use WeDevelop\Fixtures\FixtureLoader;
use WeDevelop\Grid\Model\ContentElement;
use WeDevelop\Grid\Model\GridElement;
use WeDevelop\Grid\Model\Row;
use WeDevelop\Grid\Model\Section;
use WeDevelop\Grid\Model\SharedBlock;
use WeDevelop\Grid\Model\SharedBlockReference;

/**
 * Guards the grid's E2E fixtures and its _config/dev.yml wiring of the
 * silverstripe-e2e / silverstripe-fixtures modules.
 *
 * The modules' own suites cover the endpoint and the loader (error handling,
 * method restrictions, the ledger reset). These tests only verify what the
 * GRID supplies: fixture files the loader accepts, and the reset scope those
 * fixtures and the specs need, through the real /dev/e2e-fixtures endpoint.
 * CoversNothing because every class exercised here is vendor code — incidental
 * execution of grid models must not count toward grid coverage.
 */
#[CoversNothing]
final class FixtureEndpointTest extends FunctionalTest
{
    protected $usesDatabase = true;

    private const string BASE_URL = '/dev/e2e-fixtures';

    /** The specs' address for tests/E2E/Fixture/, relative to the harness project root. */
    private const string FIXTURE_PATH = 'vendor/wedevelopnl/silverstripe-grid/tests/E2E/Fixture';

    /**
     * The records a fixture deliberately keeps off live: a page or shared block
     * that is never published, an element draft-only under a live parent, or
     * an element live with a draft change (`Class.identifier` => the field
     * that differs). Every other page and block is live, and every other
     * element is live exactly when its parent is.
     *
     * @var array<string, array{draftOnly?: list<string>, modified?: array<string, string>}>
     */
    private const array STAGE_EXCEPTIONS = [
        'CollapseTest.yml' => [
            'draftOnly' => ['Page.e2e_page', 'Page.e2e_other_page'],
        ],
        'ComplexPage.yml' => [
            'draftOnly' => [Section::class . '.section2', ContentElement::class . '.draft_leaf'],
            'modified' => [Row::class . '.row1' => 'Title', ContentElement::class . '.modified_leaf' => 'Title'],
        ],
        'DocsPage.yml' => [
            // The frame capture shows the block's "Not published yet" marker
            'draftOnly' => [SharedBlock::class . '.cta_block', ContentElement::class . '.opening_hours_block'],
            'modified' => [ContentElement::class . '.office_block' => 'Title'],
        ],
        'EmptyPage.yml' => [
            'draftOnly' => ['Page.e2e_page'],
        ],
        'HistoryViewTest.yml' => [
            // The spec creates every version through the CMS
            'draftOnly' => ['Page.e2e_history_page'],
        ],
        'SharedBlocks.yml' => [
            'draftOnly' => ['Page.e2e_shared_c', SharedBlock::class . '.block1', SharedBlock::class . '.block2'],
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Versioned::set_stage(Versioned::DRAFT);
        // The media fixtures place their image through the asset store
        TestAssetStore::activate('FixtureEndpointTest');
    }

    protected function tearDown(): void
    {
        // reset() clears the declared classes, so only records OUTSIDE that
        // scope survive a test — the bare SiteTree below is the one case.
        Versioned::withVersionedMode(static function (): void {
            Versioned::set_stage(Versioned::DRAFT);

            foreach (SiteTree::get()->filter(['ClassName' => SiteTree::class]) as $page) {
                $page->doArchive();
            }
        });

        TestAssetStore::reset();
        parent::tearDown();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function fixtureFiles(): iterable
    {
        foreach (self::fixtureFilePaths() as $path) {
            yield basename($path) => [basename($path)];
        }
    }

    #[DataProvider('fixtureFiles')]
    public function testFixtureLoadsThroughTheEndpoint(string $file): void
    {
        self::assertNotEmpty($this->loadThroughEndpoint($file));
    }

    #[DataProvider('fixtureFiles')]
    public function testFixtureRecordsLoadInTheirStatedPublishState(string $file): void
    {
        // Publish state is stated per record (`@published`), so a record that
        // misses it loads fine and only turns up as draft-only, far from its
        // cause. A page or block must be live; an element must match its
        // parent. The stated exceptions are asserted in their own right.
        $ids = $this->loadThroughEndpoint($file);
        $draftOnly = self::STAGE_EXCEPTIONS[$file]['draftOnly'] ?? [];
        $modified = self::STAGE_EXCEPTIONS[$file]['modified'] ?? [];

        foreach ([...$draftOnly, ...array_keys($modified)] as $exception) {
            self::assertArrayHasKey($exception, $ids, sprintf('%s states no record %s', $file, $exception));
        }

        foreach ($ids as $key => $id) {
            $stagedClass = self::stagedClassOf(explode('.', $key, 2)[0]);
            if ($stagedClass === null) {
                continue;
            }

            $draft = Versioned::get_by_stage($stagedClass, Versioned::DRAFT)->byID($id);
            self::assertNotNull($draft, sprintf('%s: %s is not on draft', $file, $key));

            $live = Versioned::get_by_stage($stagedClass, Versioned::LIVE)->byID($id);
            $expectLive = !in_array($key, $draftOnly, true)
                && (!$draft instanceof GridElement || self::isOnLive($draft->ParentClass, $draft->ParentID));
            self::assertSame($expectLive, $live !== null, sprintf(
                '%s: %s should %s on live',
                $file,
                $key,
                $expectLive ? 'be' : 'not be',
            ));

            if (isset($modified[$key])) {
                $field = $modified[$key];
                self::assertNotSame($draft->{$field}, $live?->{$field}, sprintf('%s: %s.%s should differ between draft and live', $file, $key, $field));
            }
        }
    }

    public function testResetRemovesLoadedGridFixtures(): void
    {
        // End-to-end proof that a reset covers what the grid fixtures write.
        $this->post(self::BASE_URL . '/load', ['file' => [self::FIXTURE_PATH . '/ElementTree.yml']]);

        self::assertGreaterThan(0, SiteTree::get()->count());
        self::assertGreaterThan(0, Section::get()->count());

        $this->post(self::BASE_URL . '/reset?confirm=1', []);

        self::assertSame(0, SiteTree::get()->count());
        self::assertSame(0, Section::get()->count());
    }

    public function testResetLeavesRecordsOfAClassTheConfigDoesNotDeclare(): void
    {
        // The scope is `Page` and its subclasses, not SiteTree: a page type
        // outside the declared classes is not the E2E database's to delete.
        // Narrowing or widening that entry is a deliberate act, not a detail.
        $unrelatedId = Versioned::withVersionedMode(static function (): int {
            Versioned::set_stage(Versioned::DRAFT);

            $page = SiteTree::create();
            $page->Title = 'Unrelated page';
            $page->URLSegment = URLSegmentFilter::create()->filter('unrelated-page');
            $page->ClassName = SiteTree::class;

            return (int) $page->write();
        });

        self::assertSame(
            SiteTree::class,
            SiteTree::get()->byID($unrelatedId)?->ClassName,
            'Test setup must produce a bare SiteTree, not a Page subclass',
        );

        FixtureLoader::singleton()->reset();

        self::assertNotNull(
            SiteTree::get()->byID($unrelatedId),
            'reset() must not delete a class the reset scope does not declare',
        );
    }

    public function testResetSweepsEverySharedBlockIncludingOnesAPageStillPlaces(): void
    {
        // A SharedBlock a spec makes in the CMS is in no load's ledger, so only
        // the declared class sweeps it — including a block placed on live
        // content, which is the cost of pointing the suite at this database.
        $ids = Versioned::withVersionedMode(static function (): array {
            Versioned::set_stage(Versioned::DRAFT);

            $orphan = SharedBlock::create();
            $orphan->Title = 'Orphaned by an earlier run';
            $orphanId = (int) $orphan->write();

            $placed = SharedBlock::create();
            $placed->Title = 'Placed on a page';
            $placedId = (int) $placed->write();

            // A reference to an empty block is refused by hierarchy validation,
            // so the block needs the root that decides where it may be placed.
            $root = Section::create();
            $root->Title = 'Block root';
            $root->ParentID = $placedId;
            $root->ParentClass = SharedBlock::class;
            $root->write();

            $page = SiteTree::create();
            $page->Title = 'Consuming page';
            $page->URLSegment = URLSegmentFilter::create()->filter('consuming-page');
            $page->ClassName = 'Page';
            $pageId = (int) $page->write();

            $reference = SharedBlockReference::create();
            $reference->BlockID = $placedId;
            $reference->ParentID = $pageId;
            $reference->ParentClass = SiteTree::class;
            $reference->Zone = 'main';
            $reference->write();

            return ['orphan' => $orphanId, 'placed' => $placedId];
        });

        FixtureLoader::singleton()->reset();

        self::assertNull(SharedBlock::get()->byID($ids['orphan']));
        self::assertNull(SharedBlock::get()->byID($ids['placed']));
    }

    public function testResetSweepsAPlacementWhosePageIsGone(): void
    {
        // Debris, not content: archiving a page leaves its placement rows
        // behind, and a placement with no page says nothing about where a block
        // sits. No load's ledger holds these — the GridElement entry in
        // reset_classes is what collects them.
        $referenceId = Versioned::withVersionedMode(static function (): int {
            Versioned::set_stage(Versioned::DRAFT);

            $block = SharedBlock::create();
            $block->Title = 'Held by debris';
            $blockId = (int) $block->write();

            $root = Section::create();
            $root->Title = 'Block root';
            $root->ParentID = $blockId;
            $root->ParentClass = SharedBlock::class;
            $root->write();

            // A placement pointing at a page id that does not exist.
            $reference = SharedBlockReference::create();
            $reference->BlockID = $blockId;
            $reference->ParentID = 999_999;
            $reference->ParentClass = SiteTree::class;
            $reference->Zone = 'main';

            return (int) $reference->write();
        });

        FixtureLoader::singleton()->reset();

        self::assertNull(
            SharedBlockReference::get()->byID($referenceId),
            'reset() must sweep a placement whose page is gone',
        );
    }

    public function testResetClassesCoverEveryFixturePageType(): void
    {
        // A spec that creates a page in the CMS leaves it outside every load's
        // ledger, so only reset_classes clears it — and the specs create pages
        // of the types the fixtures use. The match is polymorphic, so `Page`
        // covers App\MultiZonePage; a page type descending straight from
        // SiteTree would not, and fails here.
        $declared = Config::inst()->get(FixtureLoader::class, 'reset_classes');
        self::assertIsArray($declared, 'reset_classes must be configured');

        /** @var array<class-string<SiteTree>, string> $pageTypesInFixtures Page class => first fixture file using it */
        $pageTypesInFixtures = [];
        foreach (self::fixtureFilePaths() as $path) {
            foreach (self::classesIn($path) as $class) {
                if (is_a($class, SiteTree::class, true)) {
                    $pageTypesInFixtures[$class] ??= basename($path);
                }
            }
        }

        self::assertNotEmpty(
            $pageTypesInFixtures,
            'Expected the E2E fixtures to create at least one SiteTree page type',
        );

        foreach ($pageTypesInFixtures as $class => $file) {
            $covered = array_filter($declared, static fn (mixed $resetClass): bool => is_string($resetClass) && is_a($class, $resetClass, true));

            self::assertNotEmpty(
                $covered,
                sprintf(
                    'Fixture "%s" creates page type %s, which no entry in the '
                    . 'FixtureLoader.reset_classes config covers. reset() would leave those '
                    . 'pages behind. Add %s (or a parent of it) to _config/dev.yml.',
                    $file,
                    $class,
                    $class,
                ),
            );
        }
    }

    /**
     * POSTs one fixture file to the load endpoint, skipping the test when the
     * file needs a module this testbed lacks.
     *
     * @return array<string, int> `Class.identifier` => record ID
     */
    private function loadThroughEndpoint(string $file): array
    {
        $missing = array_filter(self::classesIn(self::fixtureDir() . '/' . $file), static fn (string $class): bool => !class_exists($class));
        if ($missing !== []) {
            self::markTestSkipped(sprintf('%s needs %s, not installed here', $file, implode(', ', $missing)));
        }

        $response = $this->post(self::BASE_URL . '/load', ['file' => [self::FIXTURE_PATH . '/' . $file]]);

        self::assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        $json = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($json);
        self::assertTrue($json['success']);
        self::assertIsArray($json['fixtures']);

        /** @var array<string, int> */
        return $json['fixtures'];
    }

    /**
     * The versioned base a fixture class is looked up under, or null for a
     * class whose publish state the guard does not check (files, form fields).
     *
     * @return class-string<DataObject>|null
     */
    private static function stagedClassOf(string $class): ?string
    {
        foreach ([GridElement::class, SiteTree::class, SharedBlock::class] as $stagedClass) {
            if (is_a($class, $stagedClass, true)) {
                return $stagedClass;
            }
        }

        return null;
    }

    private static function isOnLive(string $class, int $id): bool
    {
        self::assertTrue(is_a($class, DataObject::class, true), sprintf('Parent class %s is not a DataObject', $class));

        return Versioned::get_by_stage($class, Versioned::LIVE)->byID($id) !== null;
    }

    private static function fixtureDir(): string
    {
        return dirname(__DIR__, 2) . '/E2E/Fixture';
    }

    /**
     * @return list<string>
     */
    private static function fixtureFilePaths(): array
    {
        $files = glob(self::fixtureDir() . '/*.yml');
        if ($files === false || $files === []) {
            throw new RuntimeException(sprintf('No fixtures found in %s', self::fixtureDir()));
        }

        return $files;
    }

    /**
     * The classes a fixture file declares records of: its top-level keys.
     *
     * @return list<string>
     */
    private static function classesIn(string $path): array
    {
        $parsed = Yaml::parseFile($path);

        return is_array($parsed) ? array_map(strval(...), array_keys($parsed)) : [];
    }
}
