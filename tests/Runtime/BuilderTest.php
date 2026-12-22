<?php

declare(strict_types=1);

namespace BrushCSS\Tests\Runtime;

use BrushCSS\Runtime\Builder;
use BrushCSS\Tests\Support\TemporaryDirectoryTestCase;
use RuntimeException;

final class BuilderTest extends TemporaryDirectoryTestCase
{
    public function testItBuildsMinifiedUtilityCss(): void
    {
        mkdir($this->temporaryDirectory . '/views', 0755, true);
        file_put_contents($this->temporaryDirectory . '/views/page.html', '<div class="p-4 flex">');

        $stats = (new Builder())->build([
            'mode' => 'utilities',
            'content' => ['views/**/*.html'],
            'output' => ['file' => 'build/brush.css', 'minify' => true],
        ], $this->temporaryDirectory);

        self::assertSame('utilities', $stats['mode']);
        self::assertSame(1, $stats['content_files']);
        self::assertSame(2, $stats['classes_found']);
        self::assertSame('.p-4{padding:1rem}.flex{display:flex}', file_get_contents($stats['output']));
    }

    public function testItBuildsFrameworkCssAndRejectsUnsupportedModes(): void
    {
        mkdir($this->temporaryDirectory . '/views', 0755, true);
        file_put_contents($this->temporaryDirectory . '/views/page.html', '<div class="visible">');
        file_put_contents(
            $this->temporaryDirectory . '/framework.css',
            '.visible { display: block; } .unused { display: none; }'
        );

        $stats = (new Builder())->build([
            'mode' => 'framework',
            'content' => ['views/**/*.html'],
            'framework' => ['input' => ['framework.css']],
            'output' => ['file' => 'build/framework.css', 'minify' => false],
        ], $this->temporaryDirectory);

        self::assertSame(".visible{display: block;}\n", file_get_contents($stats['output']));

        $this->expectException(RuntimeException::class);
        (new Builder())->build(['mode' => 'invalid'], $this->temporaryDirectory);
    }
}
