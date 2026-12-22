<?php

declare(strict_types=1);

namespace BrushCSS\Css;

use RuntimeException;

/**
 * Small structural CSS parser. It preserves raw declarations and nested at-rules.
 * It is not a standards-complete CSS Syntax implementation.
 */
final class CssParser
{
    /** @return list<array{header:string,body:?string,raw:string}> */
    public function parse(string $css): array
    {
        $out = [];
        $n = strlen($css);
        $i = 0;
        while ($i < $n) {
            $this->skipSpaceComments($css, $i);
            if ($i >= $n) {
                break;
            }
            $start = $i;
            $quote = null;
            $paren = 0;
            $bracket = 0;
            $open = null;
            $semi = null;
            while ($i < $n) {
                $c = $css[$i];
                if ($quote !== null) {
                    if ($c === '\\\\') {
                        $i += 2;
                        continue;
                    }
                    if ($c === $quote) {
                        $quote = null;
                    }
                    $i++;
                    continue;
                }
                if ($c === '/' && ($css[$i + 1] ?? '') === '*') {
                    $this->skipComment($css, $i);
                    continue;
                }
                if ($c === '"' || $c === "'") {
                    $quote = $c;
                    $i++;
                    continue;
                }
                if ($c === '(') {
                    $paren++;
                } elseif ($c === ')') {
                    $paren--;
                } elseif ($c === '[') {
                    $bracket++;
                } elseif ($c === ']') {
                    $bracket--;
                } elseif ($paren === 0 && $bracket === 0) {
                    if ($c === '{') {
                        $open = $i;
                        break;
                    }
                    if ($c === ';') {
                        $semi = $i;
                        break;
                    }
                    if ($c === '}') {
                        break;
                    }
                }
                $i++;
            }
            if ($open === null) {
                if ($semi !== null) {
                    $raw = substr($css, $start, $semi - $start + 1);
                    $out[] = ['header' => trim(substr($css, $start, $semi - $start)), 'body' => null, 'raw' => $raw];
                    $i = $semi + 1;
                    continue;
                }
                $tail = substr($css, $start);
                if (trim($tail) !== '') {
                    $out[] = ['header' => '', 'body' => null, 'raw' => $tail];
                }
                break;
            }
            $header = trim(substr($css, $start, $open - $start));
            $i = $open + 1;
            $bodyStart = $i;
            $depth = 1;
            $quote = null;
            while ($i < $n && $depth > 0) {
                $c = $css[$i];
                if ($quote !== null) {
                    if ($c === '\\\\') {
                        $i += 2;
                        continue;
                    }
                    if ($c === $quote) {
                        $quote = null;
                    }
                    $i++;
                    continue;
                }
                if ($c === '/' && ($css[$i + 1] ?? '') === '*') {
                    $this->skipComment($css, $i);
                    continue;
                }
                if ($c === '"' || $c === "'") {
                    $quote = $c;
                    $i++;
                    continue;
                }
                if ($c === '{') {
                    $depth++;
                } elseif ($c === '}') {
                    $depth--;
                }
                $i++;
            }
            if ($depth !== 0) {
                throw new RuntimeException("Unclosed CSS block: {$header}");
            }
            $body = substr($css, $bodyStart, $i - $bodyStart - 1);
            $out[] = ['header' => $header, 'body' => $body, 'raw' => substr($css, $start, $i - $start)];
        }
        return $out;
    }

    private function skipSpaceComments(string $css, int &$i): void
    {
        $n = strlen($css);
        while ($i < $n) {
            if (ctype_space($css[$i])) {
                $i++;
                continue;
            }
            if ($css[$i] === '/' && ($css[$i + 1] ?? '') === '*') {
                $this->skipComment($css, $i);
                continue;
            }
            break;
        }
    }

    private function skipComment(string $css, int &$i): void
    {
        $end = strpos($css, '*/', $i + 2);
        if ($end === false) {
            throw new RuntimeException('Unclosed CSS comment.');
        }
        $i = $end + 2;
    }
}
