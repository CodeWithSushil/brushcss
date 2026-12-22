<?php

declare(strict_types=1);

namespace BrushCSS\Css;

final class SelectorMatcher
{
    /** @param array<string,true> $used */
    public function matches(string $selector, array $used, bool $preserveGlobal): bool
    {
        if (preg_match('/(^|[\\s>+~,(])(?:html|body|:root|\\*|::?before|::?after)(?=$|[\\s>+~.#:[,(])/', $selector)) {
            if ($preserveGlobal) {
                return true;
            }
        }
        $classes = $this->classes($selector);
        if ($classes === []) {
            return $preserveGlobal;
        }
        foreach ($classes as $class) {
            if (isset($used[$class])) {
                return true;
            }
        }
        return false;
    }

    /** @return list<string> */
    public function classes(string $selector): array
    {
        // CSS escaped identifiers are retained as written; simple utility/framework names are decoded.
        preg_match_all('/\\.((?:\\\\\\\\.|[a-zA-Z0-9_-])+)/', $selector, $m);
        return array_values(array_unique(array_map(
            static fn (string $v): string => preg_replace('/\\\\\\\\(.)/', '$1', $v) ?? $v,
            $m[1]
        )));
    }

    /** @return list<string> */
    public function split(string $selectors): array
    {
        $result = [];
        $buf = '';
        $depth = 0;
        $quote = null;
        $n = strlen($selectors);
        for ($i = 0; $i < $n; $i++) {
            $c = $selectors[$i];
            if ($quote !== null) {
                $buf .= $c;
                if ($c === '\\\\') {
                    $buf .= $selectors[++$i] ?? '';
                    continue;
                }
                if ($c === $quote) {
                    $quote = null;
                }
                continue;
            }
            if ($c === '"' || $c === "'") {
                $quote = $c;
                $buf .= $c;
                continue;
            }
            if ($c === '[' || $c === '(') {
                $depth++;
            } elseif ($c === ']' || $c === ')') {
                $depth--;
            }
            if ($c === ',' && $depth === 0) {
                if (trim($buf) !== '') {
                    $result[] = trim($buf);
                } $buf = '';
            } else {
                $buf .= $c;
            }
        }
        if (trim($buf) !== '') {
            $result[] = trim($buf);
        }
        return $result;
    }
}
