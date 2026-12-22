<?php

declare(strict_types=1);

namespace BrushCSS\Optimizer;

final class CssMinifier
{
    public function minify(string $css): string
    {
        $out = '';
        $quote = null;
        $comment = false;
        $space = false;
        $n = strlen($css);
        for ($i = 0; $i < $n; $i++) {
            $c = $css[$i];
            $next = $css[$i + 1] ?? '';
            if ($comment) {
                if ($c === '*' && $next === '/') {
                    $comment = false;
                    $i++;
                }
                continue;
            }
            if ($quote !== null) {
                $out .= $c;
                if ($c === '\\\\') {
                    $out .= $next;
                    $i++;
                    continue;
                }
                if ($c === $quote) {
                    $quote = null;
                }
                continue;
            }
            if ($c === '/' && $next === '*') {
                $comment = true;
                $i++;
                continue;
            }
            if ($c === '"' || $c === "'") {
                if ($space && $this->needsSpace($out, $c)) {
                    $out .= ' ';
                }
                $space = false;
                $quote = $c;
                $out .= $c;
                continue;
            }
            if (ctype_space($c)) {
                $space = true;
                continue;
            }
            if (str_contains('{}:;,>', $c)) {
                $out = rtrim($out);
                $out .= $c;
                $space = false;
                continue;
            }
            if ($space && $this->needsSpace($out, $c)) {
                $out .= ' ';
            }
            $space = false;
            $out .= $c;
        }
        return trim($out);
    }

    private function needsSpace(string $out, string $next): bool
    {
        if ($out === '') {
            return false;
        }
        $last = substr($out, -1);
        return preg_match('/[a-zA-Z0-9_#.)%\\-]/', $last) === 1
            && preg_match('/[a-zA-Z0-9_#.(\\-]/', $next) === 1;
    }
}
