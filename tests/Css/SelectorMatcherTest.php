<?php

declare(strict_types=1);

namespace BrushCSS\Tests\Css;

use BrushCSS\Css\SelectorMatcher;
use PHPUnit\Framework\TestCase;

final class SelectorMatcherTest extends TestCase
{
    public function testItExtractsAndSplitsSelectorClasses(): void
    {
        $matcher = new SelectorMatcher();

        self::assertSame(['card', 'active'], $matcher->classes('.card:hover, .active > span'));
        self::assertSame(['.card[data-label="a,b"]', '.active'], $matcher->split('.card[data-label="a,b"], .active'));
    }

    public function testItMatchesUsedClassesAndCanPreserveGlobalSelectors(): void
    {
        $matcher = new SelectorMatcher();

        self::assertTrue($matcher->matches('.card:hover', ['card' => true], false));
        self::assertFalse($matcher->matches('.unused', ['card' => true], false));
        self::assertTrue($matcher->matches('body', [], true));
        self::assertFalse($matcher->matches('body', [], false));
    }
}
