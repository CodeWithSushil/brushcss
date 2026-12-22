<?php

declare(strict_types=1);

namespace BrushCSS\Scanner;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use FilesystemIterator;

final class ContentScanner
{
    /**
     * @param list<string> $patterns
     * @return list<string>
     */
    public function expand(array $patterns, string $basePath): array
    {
        $files = [];
        foreach ($patterns as $pattern) {
            $pattern = str_replace('\\', '/', $pattern);
            if (str_contains($pattern, '**')) {
                $parts = explode('**', $pattern, 2);
                $directoryPart = rtrim($parts[0], '/');
                $directory = $basePath . '/' . ($directoryPart === '' ? '.' : $directoryPart);
                $suffix = $parts[1] ?? '';
                $extension = pathinfo($suffix, PATHINFO_EXTENSION);
                if (!is_dir($directory)) {
                    continue;
                }
                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)
                );
                foreach ($iterator as $item) {
                    if (!$item->isFile()) {
                        continue;
                    }
                    if ($extension !== '' && strtolower($item->getExtension()) !== strtolower($extension)) {
                        continue;
                    }
                    $files[] = $item->getPathname();
                }
                continue;
            }
            foreach (glob($basePath . '/' . $pattern) ?: [] as $file) {
                if (is_file($file)) {
                    $files[] = $file;
                }
            }
        }
        return array_values(array_unique($files));
    }

    /**
     * @param list<string> $files
     * @param list<mixed> $safelist
     * @return array<string, true>
     */
    public function scan(array $files, array $safelist = []): array
    {
        $classes = [];
        foreach ($files as $file) {
            if (!is_file($file) || !is_readable($file)) {
                continue;
            }
            $source = (string) file_get_contents($file);
            $this->collect($classes, $source);
        }
        foreach ($safelist as $class) {
            if (is_string($class) && $class !== '') {
                $classes[$class] = true;
            }
        }
        return $classes;
    }

    /** @param array<string,true> $classes */
    private function collect(array &$classes, string $source): void
    {
        // Literal class attributes and common JS/jQuery class APIs.
        $patterns = [
            "/\\bclass\\s*=\\s*([\"\\'])(.*?)\\1/s",
            "/\\bclassName\\s*=\\s*([\"\\'])(.*?)\\1/s",
            "/(?:add|remove|toggle|contains)\\s*\\(\\s*([\"\\'])(.*?)\\1/s",
            "/(?:addClass|removeClass|toggleClass)\\s*\\(\\s*([\"\\'])(.*?)\\1/s",
            "/setAttribute\\s*\\(\\s*[\"\\']class[\"\\']\\s*,\\s*([\"\\'])(.*?)\\1/s",
        ];
        foreach ($patterns as $pattern) {
            if (!preg_match_all($pattern, $source, $matches, PREG_SET_ORDER)) {
                continue;
            }
            foreach ($matches as $match) {
                $value = $match[2];
                foreach (preg_split('/\\s+/', trim($value)) ?: [] as $token) {
                    if ($token !== '' && !str_contains($token, '${') && !str_contains($token, '{{')) {
                        $classes[$token] = true;
                    }
                }
            }
        }
        // Conservative support for quoted class-like tokens in template strings.
        if (preg_match_all("/[\"']([a-zA-Z_][a-zA-Z0-9_:-]*(?:\\s+[a-zA-Z_][a-zA-Z0-9_:-]*)+)[\"']/", $source, $matches)) {
            foreach ($matches[1] as $value) {
                foreach (preg_split('/\\s+/', trim($value)) ?: [] as $token) {
                    if ($token !== '') {
                        $classes[$token] = true;
                    }
                }
            }
        }
    }
}
