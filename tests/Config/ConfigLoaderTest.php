<?php

declare(strict_types=1);

namespace BrushCSS\Tests\Config;

use BrushCSS\Config\ConfigLoader;
use BrushCSS\Tests\Support\TemporaryDirectoryTestCase;
use JsonException;
use RuntimeException;

final class ConfigLoaderTest extends TemporaryDirectoryTestCase
{
    public function testItLoadsDefaultsAndMergesConfiguration(): void
    {
        $path = $this->temporaryDirectory . '/brush.json';
        file_put_contents($path, '{"output":{"minify":false},"safelist":["visible"]}');

        $config = (new ConfigLoader())->load($path);

        self::assertSame('utilities', $config['mode']);
        self::assertSame('public/assets/brush.min.css', $config['output']['file']);
        self::assertFalse($config['output']['minify']);
        self::assertSame(['visible'], $config['safelist']);
    }

    public function testItThrowsForMissingAndInvalidConfiguration(): void
    {
        $loader = new ConfigLoader();
        try {
            $loader->load($this->temporaryDirectory . '/missing.json');
            self::fail('Expected an exception for a missing configuration file.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('Configuration file not found:', $exception->getMessage());
        }

        $path = $this->temporaryDirectory . '/invalid.json';
        file_put_contents($path, '{invalid');
        $this->expectException(JsonException::class);
        $loader->load($path);
    }
}
