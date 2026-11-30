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
use SilverStripe\Versioned\Versioned;
use SilverStripe\View\Parsers\URLSegmentFilter;
use Symfony\Component\Yaml\Yaml;
use WeDevelop\Fixtures\FixtureLoader;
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
        $missing = array_filter(self::classesIn(self::fixtureDir() . '/' . $file), static fn (string $class): bool => !class_exists($class));
        if ($missing !== []) {
            self::markTestSkipped(sprintf('%s needs %s, not installed here', $file, implode(', ', $missing)));
        }

        $response = $this->post(self::BASE_URL . '/load', ['file' => [self::FIXTURE_PATH . '/' . $file]]);

        self::assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        $json = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($json);
        self::assertTrue($json['success']);
        self::assertNotEmpty($json['fixtures']);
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
