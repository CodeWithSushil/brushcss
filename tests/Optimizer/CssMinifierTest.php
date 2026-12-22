<?php

declare(strict_types=1);

namespace BrushCSS\Tests\Optimizer;

use BrushCSS\Optimizer\CssMinifier;
use PHPUnit\Framework\TestCase;

final class CssMinifierTest extends TestCase
{
    public function testItRemovesCommentsAndUnneededWhitespace(): void
    {
        self::assertSame(
            '.card{color:red;margin:0 1px;}',
            (new CssMinifier())->minify(' /* comment */ .card { color: red; margin: 0 1px; } ')
        );
    }

    public function testItPreservesQuotedContent(): void
    {
        self::assertSame(
            '.label::before{content:"a  b";}',
            (new CssMinifier())->minify('.label::before { content: "a  b"; }')
        );
    }
}
