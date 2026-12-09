<?php

declare(strict_types=1);

namespace WeDevelop\Grid\Tests\Integration\Extensions;

use Page;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use SilverStripe\Assets\Dev\TestAssetStore;
use SilverStripe\Assets\Image;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Versioned\Versioned;
use WeDevelop\Grid\Contract\GridAdapterInterface;
use WeDevelop\Grid\Extensions\BlockMediaExtension;
use WeDevelop\Grid\Extensions\MediaExtension;
use WeDevelop\Grid\Model\ContentElement;
use WeDevelop\Grid\Tests\Integration\Support\DisablesAutoScaffolding;
use WeDevelop\Grid\Tests\Integration\Support\GridTreeFactory;
use WeDevelop\Grid\Tests\Integration\Support\RestoresGridAdapterEnv;
use WeDevelop\Grid\Tests\Integration\Support\SamplesImagePixels;
use WeDevelop\Grid\Value\AspectRatio;
use WeDevelop\Grid\Value\MediaPosition;

/**
 * What a block's media renders: the image's sizes, its alt text and caption,
 * the video's box, and where the media sits against the text at full width.
 */
#[CoversClass(MediaExtension::class)]
#[CoversClass(BlockMediaExtension::class)]
final class MediaBlockRenderingTest extends SapphireTest
{
    use DisablesAutoScaffolding;
    use RestoresGridAdapterEnv;
    use SamplesImagePixels;

    protected static $fixture_file = __DIR__ . '/../Fixture/page.yml';

    private const SMALL_IMAGE_PATH = __DIR__ . '/../../E2E/Fixture/assets/test-image.png';

    /** 3200x1800: red, green and blue vertical bands, a white square at x 270-370, y 850-950. */
    private const LARGE_IMAGE_PATH = __DIR__ . '/../../E2E/Fixture/assets/test-image-large.jpg';

    private const BODY = '<p>Body text</p>';

    private const IMAGE_TITLE = 'Boats';

    protected function setUp(): void
    {
        parent::setUp();
        Versioned::set_stage(Versioned::DRAFT);
        $this->disableAutoScaffolding();
        $this->captureGridAdapterEnv();
        $this->usePreset('tailwind');
        TestAssetStore::activate('MediaBlockRenderingTest');
    }

    protected function tearDown(): void
    {
        TestAssetStore::reset();
        $this->restoreGridAdapterEnv();
        Injector::inst()->unregisterNamedObject(GridAdapterInterface::class);
        parent::tearDown();
    }

    public function testALargeImageIsOfferedAtHalfOnceAndTwiceItsLayoutWidth(): void
    {
        $element = $this->createElement();
        $this->attachImage($element, self::LARGE_IMAGE_PATH);

        $srcset = $this->parseSrcset($element->getMediaImageSrcset());

        self::assertSame([768, 1536, 3072], array_values($srcset));
        self::assertSame(array_search(1536, $srcset, true), $element->getMediaImageSourceURL());
        self::assertSame(1536, $element->getMediaImageRealWidth());
        self::assertSame(864, $element->getMediaImageRealHeight());
    }

    public function testALargeImageRendersItsSrcsetAndSizes(): void
    {
        $element = $this->createElement();
        $this->attachImage($element, self::LARGE_IMAGE_PATH);

        $html = $element->forTemplate();

        self::assertStringContainsString(sprintf('srcset="%s"', $element->getMediaImageSrcset()), $html);
        self::assertStringContainsString('sizes="(min-width: 1536px) 1536px, 100vw"', $html);
        self::assertStringContainsString('width="1536"', $html);
        self::assertStringContainsString('height="864"', $html);
    }

    /**
     * @return iterable<string, array{string, int, string}>
     */
    public static function sizesCases(): iterable
    {
        yield 'tailwind, full width: the container reaches 1536px at 2xl' => ['tailwind', 0, '(min-width: 1536px) 1536px, 100vw'];
        yield 'tailwind, half the grid' => ['tailwind', 6, '(min-width: 1536px) 768px, 100vw'];
        yield 'bootstrap, full width: the container reaches 1320px at xxl (1400px)' => ['bootstrap', 0, '(min-width: 1400px) 1320px, 100vw'];
    }

    #[DataProvider('sizesCases')]
    public function testSizesNamesTheLayoutWidthFromTheViewportThatReachesIt(
        string $preset,
        int $contentColumns,
        string $expected,
    ): void {
        $this->usePreset($preset);
        $element = $this->createElement();
        $element->ContentColumns = $contentColumns;

        self::assertSame($expected, $element->getMediaImageSizes());
    }

    public function testASmallUploadIsServedAtItsOwnSizeWithoutASrcset(): void
    {
        $element = $this->createElement();
        $this->attachImage($element, self::SMALL_IMAGE_PATH);

        $html = $element->forTemplate();

        self::assertSame('', $element->getMediaImageSrcset());
        self::assertSame(200, $element->getMediaImageRealWidth());
        self::assertSame(150, $element->getMediaImageRealHeight());
        self::assertStringContainsString('width="200"', $html);
        self::assertStringContainsString('height="150"', $html);
        self::assertStringNotContainsString('srcset=', $html);
        self::assertStringNotContainsString('sizes=', $html);
    }

    public function testAFixedRatioIsCroppedAroundTheCentreAndNeverExceedsTheSource(): void
    {
        $element = $this->createElement();
        $element->MediaRatio = AspectRatio::Square->value;
        $this->attachImage($element, self::LARGE_IMAGE_PATH);

        // The 2x square cannot be 3072 wide: the source is only 1800 high.
        self::assertSame([768, 1536, 1800], array_values($this->parseSrcset($element->getMediaImageSrcset())));
        self::assertSame(1536, $element->getMediaImageRealWidth());
        self::assertSame(1536, $element->getMediaImageRealHeight());

        // A centred square spans source x 700-2500: red at its left edge, blue at its right.
        $crop = $this->loadImage((string) $element->getMediaImageSourceURL());
        self::assertSame('red', $this->dominantChannel($crop, 2, 768));
        self::assertSame('blue', $this->dominantChannel($crop, 1533, 768));
    }

    public function testNoImageVersionIsOfferedWhenTheFileIsMissing(): void
    {
        $element = $this->createElement();
        $image = Image::create();
        $image->Title = 'No file';
        $image->write();
        $element->MediaType = 'image';
        $element->MediaImageID = $image->ID;

        self::assertNull($element->getMediaImageSourceURL());
        self::assertSame('', $element->getMediaImageSrcset());
        self::assertNull($element->getMediaImageRealWidth());
        self::assertNull($element->getMediaImageRealHeight());
        self::assertStringNotContainsString('<img', $element->forTemplate());
    }

    public function testACaptionedImageHasAnEmptyAltAndItsCaptionOnce(): void
    {
        $element = $this->createElement();
        $element->MediaCaption = 'Harbour at dusk';
        $this->attachImage($element, self::SMALL_IMAGE_PATH);

        $html = $element->forTemplate();

        self::assertSame('', $element->getMediaImageAlt());
        self::assertStringContainsString('alt=""', $html);
        self::assertSame(1, substr_count($html, '<figcaption>'));
        self::assertSame(1, substr_count($html, 'Harbour at dusk'));
    }

    public function testAnUncaptionedImageIsDescribedByItsOwnTitleNotTheBlocks(): void
    {
        $element = $this->createElement();
        $this->attachImage($element, self::SMALL_IMAGE_PATH);

        $html = $element->forTemplate();

        self::assertSame(self::IMAGE_TITLE, $element->getMediaImageAlt());
        self::assertStringContainsString(sprintf('alt="%s"', self::IMAGE_TITLE), $html);
        self::assertStringNotContainsString('<figcaption', $html);
    }

    public function testAVideoCaptionIsAFigcaptionAndThePlayerIsNamedByTheVideo(): void
    {
        $element = $this->createVideoElement();
        $element->VideoEmbedName = 'Launch film';
        $element->MediaCaption = 'Our launch';

        $html = $element->forTemplate();

        self::assertMatchesRegularExpression('/<figure class="media-block media-block--video">/', $html);
        self::assertStringContainsString('<figcaption>Our launch</figcaption>', $html);
        self::assertStringContainsString('title="Launch film"', $html);
        self::assertSame(1, substr_count($html, 'Our launch'));
    }

    public function testAVideoOverlayIsNamedByTheVideoSoTheCaptionIsReadOnce(): void
    {
        $element = $this->createVideoElement();
        $element->VideoHasOverlay = true;
        $element->VideoEmbedThumbnail = 'https://i.ytimg.com/vi/example/hqdefault.jpg';
        $element->VideoEmbedName = 'Launch film';
        $element->MediaCaption = 'Our launch';

        $html = $element->forTemplate();

        self::assertStringContainsString('alt="Launch film"', $html);
        self::assertSame(1, substr_count($html, 'Our launch'));
    }

    public function testAnUnnamedPlayerIsNamedByTheBlockTitle(): void
    {
        $element = $this->createVideoElement();

        self::assertStringContainsString('title="Media Test"', $element->forTemplate());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function widescreenClassCases(): iterable
    {
        yield 'tailwind' => ['tailwind', 'aspect-video *:w-full *:h-full'];
        yield 'bootstrap' => ['bootstrap', 'ratio ratio-16x9'];
    }

    #[DataProvider('widescreenClassCases')]
    public function testAVideoOnAutoIsBoxedInWidescreen(string $preset, string $widescreenClass): void
    {
        $this->usePreset($preset);
        $element = $this->createVideoElement();

        self::assertSame($widescreenClass, $element->getMediaVideoRatioClass());
        self::assertStringContainsString(sprintf('<div class="%s">', $widescreenClass), $element->forTemplate());
    }

    public function testAVideoKeepsAChosenRatio(): void
    {
        $element = $this->createVideoElement();
        $element->MediaRatio = AspectRatio::Square->value;

        self::assertSame('aspect-square *:w-full *:h-full', $element->getMediaVideoRatioClass());
    }

    #[DataProvider('widescreenClassCases')]
    public function testAnImageOnAutoHasNoRatioBox(string $preset, string $widescreenClass): void
    {
        $this->usePreset($preset);
        $element = $this->createElement();
        $this->attachImage($element, self::SMALL_IMAGE_PATH);

        self::assertNull($element->getMediaRatioClass());
        self::assertStringNotContainsString($widescreenClass, $element->forTemplate());
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function fullWidthOrderCases(): iterable
    {
        yield 'before content' => [MediaPosition::First->value, true];
        yield 'nothing chosen' => ['', true];
        yield 'after content' => [MediaPosition::Last->value, false];
    }

    #[DataProvider('fullWidthOrderCases')]
    public function testAtFullWidthMediaPositionSetsThePageOrder(string $position, bool $mediaFirst): void
    {
        $element = $this->createElement();
        $element->MediaPosition = $position;
        $this->attachImage($element, self::SMALL_IMAGE_PATH);

        $html = $element->forTemplate();
        $mediaAt = strpos($html, '<figure');
        $textAt = strpos($html, self::BODY);

        self::assertNotFalse($mediaAt);
        self::assertNotFalse($textAt);
        self::assertSame($mediaFirst, $mediaAt < $textAt);
        self::assertStringNotContainsString('grid-cols-12', $html);
    }

    /**
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function afterContentOnDesktopCases(): iterable
    {
        yield 'tailwind' => [
            'tailwind',
            'grid grid-cols-12 items-center',
            'col-span-12 order-1 sm:order-2',
            'col-span-12 order-2 sm:order-1',
        ];
        yield 'bootstrap' => [
            'bootstrap',
            'row align-items-center',
            'col-12 order-1 order-md-2',
            'col-12 order-2 order-md-1',
        ];
    }

    /**
     * Media stays first in page order, so a phone and a screen reader meet it
     * before the text; only the order classes move it below the text from the
     * default viewport up.
     */
    #[DataProvider('afterContentOnDesktopCases')]
    public function testAtFullWidthAfterContentOnDesktopKeepsMediaFirstAndMovesItBelowByOrderClasses(
        string $preset,
        string $rowClasses,
        string $mediaColumnClasses,
        string $contentColumnClasses,
    ): void {
        $this->usePreset($preset);
        $element = $this->createElement();
        $element->MediaPosition = MediaPosition::LastOnDesktop->value;
        $this->attachImage($element, self::SMALL_IMAGE_PATH);

        $html = $element->forTemplate();
        $offsets = [
            'row' => strpos($html, sprintf('<div class="%s">', $rowClasses)),
            'media column' => strpos($html, sprintf('<div class="%s">', $mediaColumnClasses)),
            'media' => strpos($html, '<figure'),
            'content column' => strpos($html, sprintf('<div class="%s">', $contentColumnClasses)),
            'text' => strpos($html, self::BODY),
        ];

        foreach ($offsets as $part => $offset) {
            self::assertNotFalse($offset, sprintf('The %s is missing from the markup.', $part));
        }
        $inPageOrder = $offsets;
        asort($inPageOrder);
        self::assertSame(array_keys($offsets), array_keys($inPageOrder));
    }

    private function usePreset(string $preset): void
    {
        $this->pinAdapterEnv($preset);
        Injector::inst()->unregisterNamedObject(GridAdapterInterface::class);
    }

    private function createElement(): ContentElement
    {
        $page = $this->objFromFixture(Page::class, 'test_page');
        ['column' => $column] = GridTreeFactory::containerTree($page);

        $element = GridTreeFactory::contentElement($column, title: 'Media Test');
        $element->HTML = self::BODY;

        return $element;
    }

    /**
     * Video fields are set in memory only: a write would resolve the embed over
     * the network.
     */
    private function createVideoElement(): ContentElement
    {
        $element = $this->createElement();
        $element->MediaType = 'video';
        $element->VideoURL = 'https://www.youtube.com/watch?v=example';
        $element->VideoEmbedURL = 'https://www.youtube.com/embed/example';

        return $element;
    }

    private function attachImage(ContentElement $element, string $path): void
    {
        $image = Image::create();
        $image->setFromLocalFile($path, 'media-' . basename($path));
        $image->Title = self::IMAGE_TITLE;
        $image->write();

        $element->MediaType = 'image';
        $element->MediaImageID = $image->ID;
    }

    /**
     * @return array<string, int> URL => width descriptor, in srcset order
     */
    private function parseSrcset(string $srcset): array
    {
        $candidates = [];
        foreach (explode(', ', $srcset) as $candidate) {
            [$url, $descriptor] = explode(' ', $candidate);
            $candidates[$url] = (int) rtrim($descriptor, 'w');
        }

        return $candidates;
    }
}
