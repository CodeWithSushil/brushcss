<?php

declare(strict_types=1);

namespace BrushCSS\Runtime;

use BrushCSS\Scanner\ContentScanner;
use BrushCSS\Utility\UtilityCompiler;
use BrushCSS\Extractor\CssExtractor;
use BrushCSS\Optimizer\CssMinifier;
use RuntimeException;

final class Builder
{
    public function __construct(
        private readonly ContentScanner $scanner = new ContentScanner(),
        private readonly UtilityCompiler $utilities = new UtilityCompiler(),
        private readonly CssExtractor $extractor = new CssExtractor(),
        private readonly CssMinifier $minifier = new CssMinifier()
    ) {
    }

    /**
     * @param array<string, mixed> $config
     * @return array{
     *     mode: string,
     *     content_files: int,
     *     classes_found: int,
     *     bytes_before_minify: int,
     *     bytes_written: int,
     *     output: string
     * }
     */
    public function build(array $config, string $root): array
    {
        $mode = $config['mode'] ?? 'utilities';
        if (!in_array($mode, ['utilities', 'framework'], true)) {
            throw new RuntimeException("Unsupported mode '{$mode}'. Use utilities or framework.");
        }
        $contentFiles = $this->scanner->expand($config['content'] ?? [], $root);
        $classes = $this->scanner->scan($contentFiles, $config['safelist'] ?? []);
        if ($mode === 'utilities') {
            $css = $this->utilities->compile($classes, $config['utilities'] ?? []);
        } else {
            $inputs = $config['framework']['input'] ?? [];
            $cssInput = '';
            foreach ($inputs as $input) {
                $path = $root . '/' . ltrim((string) $input, '/');
                if (!is_file($path) || !is_readable($path)) {
                    throw new RuntimeException("CSS input not found or unreadable: {$input}");
                }
                $cssInput .= (string) file_get_contents($path) . "\n";
            }
            if ($cssInput === '') {
                throw new RuntimeException('Framework mode requires at least one framework.input CSS file.');
            }
            $css = $this->extractor->extract($cssInput, $classes, true);
        }
        $originalSize = strlen($css);
        if (!empty($config['output']['minify'])) {
            $css = $this->minifier->minify($css);
        }
        $output = $root . '/' . ltrim((string) ($config['output']['file'] ?? 'public/assets/brush.min.css'), '/');
        $dir = dirname($output);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException("Cannot create output directory: {$dir}");
        }
        if (file_put_contents($output, $css, LOCK_EX) === false) {
            throw new RuntimeException("Cannot write output: {$output}");
        }
        return [
            'mode' => $mode, 'content_files' => count($contentFiles),
            'classes_found' => count($classes), 'bytes_before_minify' => $originalSize,
            'bytes_written' => strlen($css), 'output' => $output
        ];
    }
}
