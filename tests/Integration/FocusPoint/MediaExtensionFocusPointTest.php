<?php

declare(strict_types=1);

namespace WeDevelop\Grid\Tests\Integration\FocusPoint;

use GdImage;
use Page;
use PHPUnit\Framework\Attributes\CoversClass;
use SilverStripe\Assets\Dev\TestAssetStore;
use SilverStripe\Assets\Image;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Versioned\Versioned;
use WeDevelop\Grid\Contract\GridAdapterInterface;
use WeDevelop\Grid\Extensions\MediaExtension;
use WeDevelop\Grid\Model\ContentElement;
use WeDevelop\Grid\Tests\Integration\Support\DisablesAutoScaffolding;
use WeDevelop\Grid\Tests\Integration\Support\GridTreeFactory;
use WeDevelop\Grid\Tests\Integration\Support\RestoresGridAdapterEnv;
use WeDevelop\Grid\Tests\Integration\Support\SamplesImagePixels;
use WeDevelop\Grid\Value\AspectRatio;

/**
 * With jonom/focuspoint installed (optional-modules testbed only), a block
 * image cropped to a ratio keeps the editor's focus point in view.
 */
#[CoversClass(MediaExtension::class)]
final class MediaExtensionFocusPointTest extends SapphireTest
{
    use DisablesAutoScaffolding;
    use RestoresGridAdapterEnv;
    use SamplesImagePixels;

    protected static $fixture_file = __DIR__ . '/../Fixture/page.yml';

    /** 3200x1800: red, green and blue vertical bands, a white square at x 270-370, y 850-950. */
    private const LARGE_IMAGE_PATH = __DIR__ . '/../../E2E/Fixture/assets/test-image-large.jpg';

    protected function setUp(): void
    {
        parent::setUp();
        Versioned::set_stage(Versioned::DRAFT);
        $this->disableAutoScaffolding();
        $this->captureGridAdapterEnv();
        $this->pinAdapterEnv('tailwind');
        Injector::inst()->unregisterNamedObject(GridAdapterInterface::class);
        TestAssetStore::activate('MediaExtensionFocusPointTest');
    }

    protected function tearDown(): void
    {
        TestAssetStore::reset();
        $this->restoreGridAdapterEnv();
        Injector::inst()->unregisterNamedObject(GridAdapterInterface::class);
        parent::tearDown();
    }

    public function testACropKeepsAnOffCentreFocusPointInView(): void
    {
        // Focus on the white square: x 320 of 3200, y 900 of 1800.
        $element = $this->createSquareImageElement(focusX: -0.8);

        $crop = $this->loadImage((string) $element->getMediaImageSourceURL());

        self::assertSame(1536, imagesx($crop));
        self::assertSame(1536, imagesy($crop));
        self::assertTrue($this->containsWhite($crop), 'The focus point is not inside the crop');
        // A centred square ends at source x 2500 (blue); this one ends in the green band.
        self::assertSame('green', $this->dominantChannel($crop, 1533, 768));
    }

    public function testAnImageWithoutAFocusPointIsCroppedAroundItsCentre(): void
    {
        $element = $this->createSquareImageElement(focusX: 0.0);

        $crop = $this->loadImage((string) $element->getMediaImageSourceURL());

        self::assertFalse($this->containsWhite($crop));
        self::assertSame('red', $this->dominantChannel($crop, 2, 768));
        self::assertSame('blue', $this->dominantChannel($crop, 1533, 768));
    }

    public function testTheFocusCropIsNeverWiderThanTheSource(): void
    {
        $element = $this->createSquareImageElement(focusX: -0.8);

        preg_match_all('/ (\d+)w/', $element->getMediaImageSrcset(), $widths);

        // The 2x square cannot be 3072 wide: the source is only 1800 high.
        self::assertSame(['768', '1536', '1800'], $widths[1]);
    }

    private function createSquareImageElement(float $focusX): ContentElement
    {
        $page = $this->objFromFixture(Page::class, 'test_page');
        ['column' => $column] = GridTreeFactory::containerTree($page);
        $element = GridTreeFactory::contentElement($column, title: 'Focus Test');

        $image = Image::create();
        $image->setFromLocalFile(self::LARGE_IMAGE_PATH, 'focus-' . basename(self::LARGE_IMAGE_PATH));
        $image->write();
        // The package records the image's size on a write of a saved record only.
        $image->FocusPoint->setX($focusX);
        $image->FocusPoint->setY(0.0);
        $image->write();

        $element->MediaType = 'image';
        $element->MediaImageID = $image->ID;
        $element->MediaRatio = AspectRatio::Square->value;

        return $element;
    }

    private function containsWhite(GdImage $image): bool
    {
        for ($x = 0; $x < imagesx($image); $x += 10) {
            for ($y = 0; $y < imagesy($image); $y += 10) {
                if ($this->dominantChannel($image, $x, $y) === 'white') {
                    return true;
                }
            }
        }

        return false;
    }
}
