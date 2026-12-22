<?php

declare(strict_types=1);

namespace BrushCSS\Tests\Css;

use BrushCSS\Css\CssParser;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class CssParserTest extends TestCase
{
    public function testItParsesRulesDirectivesAndNestedBlocks(): void
    {
        $blocks = (new CssParser())->parse(
            '/* comment */ @import "theme.css"; .card { color: red; } @media (min-width: 600px) { .wide { display: block; } }'
        );

        self::assertSame(
            [
                ['header' => '@import "theme.css"', 'body' => null, 'raw' => '@import "theme.css";'],
                ['header' => '.card', 'body' => ' color: red; ', 'raw' => '.card { color: red; }'],
                [
                    'header' => '@media (min-width: 600px)',
                    'body' => ' .wide { display: block; } ',
                    'raw' => '@media (min-width: 600px) { .wide { display: block; } }',
                ],
            ],
            $blocks
        );
    }

    public function testItThrowsForUnclosedBlocksAndComments(): void
    {
        $parser = new CssParser();

        try {
            $parser->parse('.card { color: red;');
            self::fail('Expected an exception for an unclosed block.');
        } catch (RuntimeException $exception) {
            self::assertSame('Unclosed CSS block: .card', $exception->getMessage());
        }

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unclosed CSS comment.');
        $parser->parse('/* unclosed');
    }
}
