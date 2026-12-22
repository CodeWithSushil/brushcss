<?php

declare(strict_types=1);

namespace BrushCSS\Extractor;

use BrushCSS\Css\CssParser;
use BrushCSS\Css\SelectorMatcher;

final class CssExtractor
{
    public function __construct(
        private readonly CssParser $parser = new CssParser(),
        private readonly SelectorMatcher $matcher = new SelectorMatcher()
    ) {
    }

    /** @param array<string,true> $used */
    public function extract(string $css, array $used, bool $preserveGlobal = true): string
    {
        return $this->process($css, $used, $preserveGlobal);
    }

    /** @param array<string,true> $used */
    private function process(string $css, array $used, bool $preserveGlobal): string
    {
        $out = '';
        foreach ($this->parser->parse($css) as $block) {
            $header = $block['header'];
            $body = $block['body'];
            if ($body === null) {
                // Keep charset/import/namespace directives; imports should preferably be bundled beforehand.
                if (preg_match('/^@(charset|import|namespace)\\b/i', $header)) {
                    $out .= $block['raw'] . "\n";
                }
                continue;
            }
            if (preg_match('/^@(media|supports|container|layer|document)\\b/i', $header)) {
                $inner = $this->process($body, $used, $preserveGlobal);
                if (trim($inner) !== '') {
                    $out .= $header . "{" . $inner . "}\n";
                }
                continue;
            }
            if (preg_match('/^@(?:-webkit-)?(?:keyframes)\\b/i', $header)) {
                // Keep keyframes conservatively: animation names can be referenced indirectly.
                $out .= $block['raw'] . "\n";
                continue;
            }
            if (str_starts_with($header, '@')) {
                // Font-face and unknown at-rules are retained to avoid breaking font/icon libraries.
                if (preg_match('/^@(font-face|property|counter-style)\\b/i', $header)) {
                    $out .= $block['raw'] . "\n";
                }
                continue;
            }
            $keep = [];
            foreach ($this->matcher->split($header) as $selector) {
                if ($this->matcher->matches($selector, $used, $preserveGlobal)) {
                    $keep[] = $selector;
                }
            }
            if ($keep !== []) {
                $out .= implode(',', $keep) . '{' . trim($body) . "}\n";
            }
        }
        return $out;
    }
}
