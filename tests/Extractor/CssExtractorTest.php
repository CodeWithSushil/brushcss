<?php

declare(strict_types=1);

namespace BrushCSS\Tests\Extractor;

use BrushCSS\Extractor\CssExtractor;
use PHPUnit\Framework\TestCase;

final class CssExtractorTest extends TestCase
{
    public function testItKeepsUsedSelectorsAndConservativeAtRules(): void
    {
        $css = '.used, .unused { color: red; } .unused { display: none; }'
            . '@media (min-width: 600px) { .used { display: block; } }'
            . '@keyframes fade { from { opacity: 0; } to { opacity: 1; } }'
            . '@font-face { font-family: Example; }';

        self::assertSame(
            ".used{color: red;}\n@media (min-width: 600px){.used{display: block;}\n}\n"
                . "@keyframes fade { from { opacity: 0; } to { opacity: 1; } }\n"
                . "@font-face { font-family: Example; }\n",
            (new CssExtractor())->extract($css, ['used' => true], false)
        );
    }

    public function testItPreservesGlobalSelectorsWhenRequested(): void
    {
        self::assertSame(
            "body{margin: 0;}\n",
            (new CssExtractor())->extract('body { margin: 0; }', [], true)
        );
        self::assertSame('', (new CssExtractor())->extract('body { margin: 0; }', [], false));
    }
}
