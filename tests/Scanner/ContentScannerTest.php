<?php

declare(strict_types=1);

namespace BrushCSS\Tests\Scanner;

use BrushCSS\Scanner\ContentScanner;
use BrushCSS\Tests\Support\TemporaryDirectoryTestCase;

final class ContentScannerTest extends TemporaryDirectoryTestCase
{
    public function testItExpandsRecursivePatternsAndScansClassesAndSafelist(): void
    {
        mkdir($this->temporaryDirectory . '/views/nested', 0755, true);
        file_put_contents($this->temporaryDirectory . '/views/home.php', '<div class="p-4 text-center">');
        file_put_contents($this->temporaryDirectory . '/views/nested/app.js', "element.classList.add('is-active');");
        file_put_contents($this->temporaryDirectory . '/views/skip.css', '.not-scanned { color: red; }');

        $scanner = new ContentScanner();
        $files = $scanner->expand(['views/**/*.php', 'views/**/*.js'], $this->temporaryDirectory);
        sort($files);

        self::assertSame(
            [
                $this->temporaryDirectory . '/views/home.php',
                $this->temporaryDirectory . '/views/nested/app.js',
            ],
            $files
        );
        self::assertSame(
            ['p-4' => true, 'text-center' => true, 'is-active' => true, 'safelist-item' => true],
            $scanner->scan($files, ['safelist-item'])
        );
    }
}
