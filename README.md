> [!IMPORTANT]
> ## Need help?
> I build and maintain reliable web applications, with a focus on PHP, WordPress, and software quality.
> 
> If this package helps your team, feel free to reach out for consulting, development work, or sponsorship.

# WordPress Stubs

[![Packagist stats](https://img.shields.io/packagist/dt/php-stubs/wordpress-stubs.svg)](https://packagist.org/packages/php-stubs/wordpress-stubs/stats)
[![Packagist](https://img.shields.io/packagist/v/php-stubs/wordpress-stubs.svg?color=4CC61E&style=popout)](https://packagist.org/packages/php-stubs/wordpress-stubs)
[![Build Status](https://github.com/php-stubs/wordpress-stubs/actions/workflows/integrate.yml/badge.svg)](https://github.com/php-stubs/wordpress-stubs/actions)

It provides stub declarations for [WordPress](https://wordpress.org/)
core functions, classes and interfaces, **globals are not included**.
These stubs can help plugin and theme developers leverage static analysis tools
like [PHPStan](https://github.com/phpstan/phpstan).

The stubs are generated from [official WordPress.org release archives](https://wordpress.org/download/releases/)
using [php-stubs/generator](https://github.com/php-stubs/generator).

### Requirements

- PHP 7.4 or 8.0

### Installation

Require this package as a development dependency with [Composer](https://getcomposer.org).

```bash
composer require --dev php-stubs/wordpress-stubs
```

Alternatively you may download `wordpress-stubs.php` directly.

### Usage with PHPStan

```bash
composer require --dev szepeviktor/phpstan-wordpress
```

The package [`szepeviktor/phpstan-wordpress`](https://github.com/szepeviktor/phpstan-wordpress)
depends on [`phpstan/phpstan`](http://github.com/phpstan/phpstan) and this one.
Please do read
[that package's README](https://github.com/szepeviktor/phpstan-wordpress/blob/master/README.md)
and see the `example` directory over there.

### Usage with Psalm

Update your Psalm config to include this section.

```xml
<stubs>
    <file name="vendor/php-stubs/wordpress-stubs/wordpress-stubs.php" />
</stubs>
```

Furthermore ensure WordPress core is _not_ included in `<projectFiles>`.

### Usage in Intellisense

If your IDE has trouble parsing all of WordPress
you may find the stubs useful for enabling code completion and related features.
For example there are [instructions](https://github.com/bmewburn/vscode-intelephense/issues/113)
for usage with VSCode's
[Intelephense](https://marketplace.visualstudio.com/items?itemName=bmewburn.vscode-intelephense-client)
extension.

### Versioning

This package is versioned to match the WordPress version from which the stubs are generated.

### Generating stubs for a different WordPress version

1. Run modern PHP version
1. Clone this repository and `cd` into it
1. In `source/composer.json`, update the `wordpress/core` requirement and package version,
   and the package's `dist.url` to the matching official ZIP archive.
   For an initial release, use a Composer version such as `7.2.0` and an archive named `wordpress-7.2.zip`.
1. Run `composer update`
1. And run `./generate.sh`

The `wordpress-stubs.php` file should now be updated.

Composer downloads the selected release directly from WordPress.org into
`source/wordpress` using `johnpbloch/wordpress-core-installer`.
To update only the source dependencies, run `composer --working-dir=source/ update`.

`release-latest-versions.sh` reads the WordPress.org stable-check API and generates
the latest five releases for each configured branch. Initial releases such as
`7.2` receive a `v7.2.0` stub tag. The script creates local commits and tags.

### Reviewing PHPStan annotation overrides

Stub generation logs each overridden annotation as three lines: the symbol name,
the original `Core:` tag, and the replacement `Map:` tag. The symbol line also
includes `[similarity: N, recommendation: delete|review]`. Capture STDERR during
generation, then analyze that log without regenerating stubs:

```sh
./generate.sh 2> overrides.log
php8.5 recommend-phpstan-tags.php overrides.log > recommendations.json
```

Each JSON record contains `symbol`, `core`, `map`, `similarity`, `recommendation`,
and `difference`. A similarity of **10** means the parsed annotations are identical
after ignoring descriptions, formatting, global namespace prefixes, and union or
intersection member order. Only these records receive a `delete` recommendation.

Scores **0–9** estimate structural overlap and always require review. They are not
probabilities, subtype checks, or proof that removing a map entry is safe. The
report shows up to five differing features on each side. Templates include their
name, variance, bound, and default in the identity check. Invalid annotations
receive a score of 0 and require manual review.

The command only reads the log; it does not modify the map or run generation.
After accepting recommendations, regenerate once and run the full test suite.

This maintenance branch generates stubs for WordPress 7.1.x only.
Use the matching branch for its function map, finder, visitor, and tests.
