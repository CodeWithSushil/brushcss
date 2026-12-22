<?php

declare(strict_types=1);

namespace BrushCSS\Config;

use RuntimeException;

final class ConfigLoader
{
    /** @return array<string, mixed> */
    public function load(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException("Configuration file not found: {$path}");
        }
        $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new RuntimeException('Configuration must contain a JSON object.');
        }
        return array_replace_recursive([
            'mode' => 'utilities',
            'content' => [],
            'utilities' => ['prefix' => '', 'important' => false],
            'framework' => ['name' => 'custom', 'input' => []],
            'output' => ['file' => 'public/assets/brush.min.css', 'minify' => true],
            'safelist' => [],
            'watch' => false,
        ], $data);
    }
}
