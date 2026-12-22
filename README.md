# BrushCSS

BrushCSS is a PHP CSS utility compiler and framework CSS extractor.

It has two **mutually exclusive** build modes:

- `utilities`: generate CSS for BrushCSS utility classes only.
- `framework`: scan content files and extract used selectors from supplied CSS files only.

BrushCSS does not automatically combine its utility output with Bootstrap, Bulma, or another framework.

## Requirements

- PHP 8.2+
- Composer 2

## Install

```bash
composer install
chmod +x bin/brush
```

## Default: BrushCSS utilities

Keep `mode` set to `utilities` in `brush.config.json`:

```json
{
  "mode": "utilities",
  "content": ["resources/**/*.php", "resources/**/*.html", "resources/**/*.js"],
  "utilities": {"prefix": "", "important": false},
  "framework": {"name": "custom", "input": []},
  "output": {"file": "public/assets/brush.min.css", "minify": true},
  "safelist": [],
  "watch": false
}
```

Example utility classes: `p-4`, `mt-2`, `flex`, `grid`, `text-center`, `bg-blue-600`, `rounded-lg`, `shadow-md`, `hover:bg-blue-600`.

## Bootstrap-only extraction

Set `mode` to `framework`, disable utility generation (utility mode is not invoked), and provide the Bootstrap CSS file:

```json
{
  "mode": "framework",
  "content": ["resources/**/*.php", "resources/**/*.html", "resources/**/*.js"],
  "framework": {
    "name": "bootstrap",
    "input": ["vendor/bootstrap/bootstrap.min.css"]
  },
  "output": {"file": "public/assets/bootstrap.min.css", "minify": true},
  "safelist": ["show", "active", "fade"],
  "watch": false
}
```

## Bulma or any other CSS

Use the same `framework` mode and change `framework.input` to the CSS file(s) you want to process. The `name` is descriptive; the generic extractor does not require a framework-specific adapter.

## CLI

```bash
php bin/brush
php bin/brush --mode=utilities
php bin/brush --framework=bootstrap
php bin/brush --framework=bulma
php bin/brush --input=vendor/library/library.css
php bin/brush --production
php bin/brush --no-minify
php bin/brush --analyze
php bin/brush --watch
```

`--framework=...` uses the CSS paths already configured in `framework.input`. `--input=...` overrides the configured CSS input with one file.

## Important limitations of this first release

This is a useful testable MVP, not a standards-complete CSS optimizer:

- Source scanning detects literal class attributes and common JS class APIs. Dynamically assembled class names must be added to `safelist`.
- CSS selector matching keeps a rule if any class in a selector is found. Complex selectors may therefore be retained conservatively or need safelisting.
- The extractor preserves global selectors by default to avoid breaking resets and element styling; this reduces purge aggressiveness.
- `@keyframes`, `@font-face`, and some at-rules are retained conservatively.
- CSS `@import` is preserved, not recursively bundled.
- The utility compiler intentionally supports a starter utility set. Extend `UtilityCompiler` as the project grows.
- The watcher is polling-based and currently watches existing matched files; newly created files may require restarting the watcher.
- Always test extracted CSS in your actual application before deploying. Dynamic states, plugin-generated classes, icon fonts, and JS-driven components commonly need safelist entries.

## Development

Install the development tools and run the test, static-analysis, and PSR-12 formatting checks:

```bash
composer install
composer test
composer analyse
composer format:check
```

Use `composer format` to apply Laravel Pint's PSR-12 style.

## License

MIT
