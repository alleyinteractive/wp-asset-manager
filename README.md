# WordPress Asset Manager

Asset Manager is a toolkit for managing front-end assets and more tightly controlling where, when, and how they're loaded.

## Installation

Download a [tagged release](https://github.com/alleyinteractive/wp-asset-manager/releases), install it into your plugins directory, and activate it on the plugins screen.

Or install with Composer:

```sh
composer require alleyinteractive/wp-asset-manager
```

## Quick start

The `am_enqueue_*` functions take the same parameters as their core WordPress equivalents, plus a few of their own. Options can be passed as an array or as individual parameters.

```php
// Load a CSS asset asynchronously.
am_enqueue_style(
  [
    'handle'      => 'site-styles',
    'src'         => 'css/styles.css',
    'deps'        => [],
    'condition'   => 'global',
    'load_method' => 'async', // 'sync', 'inline', 'async'
    'version'     => '1.0.0',
    'load_hook'   => 'wp_head',
    'media'       => 'all', // 'print', 'screen', or any valid media query
  ]
);
```

### JavaScript modules

On WordPress 6.5+, use `am_enqueue_script_module()` to enqueue a module with Asset Manager's
loading conditions. Keep using `am_enqueue_script()` for classic scripts. Register module
dependencies with WordPress's `wp_register_script_module()`.

```php
add_action( 'wp_enqueue_scripts', static function () {
  wp_register_script_module( '@site/gallery', get_theme_file_uri( 'js/gallery.js' ) );

  am_enqueue_script_module(
    [
      'handle'    => '@site/main',
      'src'       => get_theme_file_uri( 'js/main.js' ),
      'deps'      => [ [ 'id' => '@site/gallery', 'import' => 'dynamic' ] ],
      'condition' => 'single',
      'version'   => '1.0.0',
    ]
  );
} );
```

Module dependencies are module IDs, not classic script handles. WordPress handles the import map,
module preloads, and output timing; classic script options such as `load_method` and `load_hook`
do not apply. On WordPress 6.3–6.4, `am_enqueue_script_module()` does nothing. If your code also
supports those versions, guard direct calls to `wp_register_script_module()` with `function_exists()`.

## Documentation

Full API reference lives in the [wiki](https://github.com/alleyinteractive/wp-asset-manager/wiki):

* **[Enqueue Functions](https://github.com/alleyinteractive/wp-asset-manager/wiki/Enqueue-Functions)** — `am_enqueue_script`, `am_enqueue_style`, and the full list of enqueue options.
* **[Conditions](https://github.com/alleyinteractive/wp-asset-manager/wiki/Conditions)** — control when an asset loads, and register your own conditions.
* **[Inline Assets](https://github.com/alleyinteractive/wp-asset-manager/wiki/Inline-Assets)** — print file contents or global JavaScript variables into the document.
* **[Preload](https://github.com/alleyinteractive/wp-asset-manager/wiki/Preload)** — `am_preload` and its options.
* **[SVG Sprite](https://github.com/alleyinteractive/wp-asset-manager/wiki/SVG-Sprite)** — register, display, and manage SVG symbols in a sprite sheet.

## Requirements

* WordPress: 6.3+
* PHP: 8.3+

## Downloads and Versioning

You can view [Asset Manager's official releases here](https://github.com/alleyinteractive/wp-asset-manager/releases).

The `production` branch is the latest stable release. The `production-built` branch tracks the same release with dependencies included, for sites that install the plugin directly from Git.

## License

[GPL-2.0-only](license.txt)

## Contributing

Bug reports and pull requests are welcome. See [CONTRIBUTING.md](CONTRIBUTING.md) for setup, tests, and coding standards.
