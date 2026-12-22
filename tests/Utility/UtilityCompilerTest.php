<?php

declare(strict_types=1);

namespace BrushCSS\Tests\Utility;

use BrushCSS\Utility\UtilityCompiler;
use PHPUnit\Framework\TestCase;

final class UtilityCompilerTest extends TestCase
{
    public function testItCompilesSupportedUtilitiesAndVariants(): void
    {
        $css = (new UtilityCompiler())->compile([
            'p-4' => true,
            'hover:bg-blue-600' => true,
            'unsupported-class' => true,
            'lg:flex' => true,
        ]);

        self::assertSame(".p-4{padding:1rem}\n.hover\\:bg-blue-600:hover{background-color:#2563eb}", $css);
    }

    public function testItAppliesPrefixAndImportantOptions(): void
    {
        self::assertSame(
            '.tw-mt-2{margin-top:0.5rem !important}',
            (new UtilityCompiler())->compile(
                ['tw-mt-2' => true, 'mt-4' => true],
                ['prefix' => 'tw-', 'important' => true]
            )
        );
    }
}
