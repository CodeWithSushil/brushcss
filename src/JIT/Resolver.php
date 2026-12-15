<?php

namespace BrushCSS\JIT;

use BrushCSS\Core\CSSRule;

final class Resolver
{
    public function resolve(string $class): ?CSSRule
    {
        return match (true) {

            str_starts_with($class, 'p-') => new CSSRule(".{$class}", ['padding' => '16px']),

            str_starts_with($class, 'mt-') => new CSSRule(".{$class}", ['margin-top' => '20px']),

            str_starts_with($class, 'bg-') => new CSSRule(".{$class}", ['background' => '#3b82f6']),

            default => null
        };
    }
}
