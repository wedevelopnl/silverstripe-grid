<?php

declare(strict_types=1);

namespace WeDevelop\Grid\Tests\Integration\Support;

use GdImage;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SilverStripe\Assets\Dev\TestAssetStore;
use SplFileInfo;

/**
 * Reads back a served image variant to check which part of the source a crop
 * kept. Needs an active TestAssetStore.
 */
trait SamplesImagePixels
{
    /**
     * Loads the file behind a served URL. Variant file names are unique, so the
     * name alone finds it, whether the file sits in the public or the protected
     * store.
     */
    private function loadImage(string $url): GdImage
    {
        $name = rawurldecode(basename((string) parse_url($url, PHP_URL_PATH)));
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(TestAssetStore::base_path()));

        /** @var SplFileInfo $file */
        foreach ($files as $file) {
            if ($file->getFilename() === $name) {
                $image = imagecreatefromstring((string) file_get_contents($file->getPathname()));
                if ($image === false) {
                    throw new RuntimeException(sprintf('Cannot decode %s', $file->getPathname()));
                }

                return $image;
            }
        }

        throw new RuntimeException(sprintf('No file named %s in the test asset store', $name));
    }

    /**
     * The test images are flat colour bands, so the strongest channel names the
     * band; all three channels high reads as the white marker.
     *
     * @return 'red'|'green'|'blue'|'white'
     */
    private function dominantChannel(GdImage $image, int $x, int $y): string
    {
        $rgb = imagecolorat($image, $x, $y);
        $channels = ['red' => ($rgb >> 16) & 0xFF, 'green' => ($rgb >> 8) & 0xFF, 'blue' => $rgb & 0xFF];

        if (min($channels) > 200) {
            return 'white';
        }

        arsort($channels);

        return array_key_first($channels);
    }
}
