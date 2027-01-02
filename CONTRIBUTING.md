# Contributing

All packages are developed in this repository. The repositories of the individual packages are read-only copies, so open
issues and pull requests here.

## Getting started

You need PHP 8.3 or newer and [Composer](https://getcomposer.org). The tests also need `git` with `git subtree`, `curl`
and `jq`.

```sh
composer install
```

The packages are in `packages/*`. The workspace installs them from there through a Composer path repository, so a change
in one package is immediately available in the others.

`par/collections` uses the [`ds` extension](https://github.com/php-ds/ext-ds). You do not need it to work on the code: the
workspace installs the polyfill, which PHP uses when the extension is missing. CI tests both.

## Checks

CI runs these checks for every pull request, on every supported PHP version:

```sh
composer test         # PHPUnit
composer style:check  # PSR-12, with PHP-CS-Fixer
composer analyse      # PHPStan, level 8
```

`composer style:fix` corrects the code style.

## Documentation

When a change affects how people use a package, update the [documentation website](docs/website.md) in the same pull
request.

## Changelogs

Packages are versioned independently, so each package has its own `CHANGELOG.md`. Add a line under `Unreleased` in the
same pull request as a change that users of the package will notice. Use the sections of
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/): `Added`, `Changed`, `Deprecated`, `Removed`, `Fixed` and
`Security`. Leave out internal changes such as tests, CI and refactoring.

## For maintainers

- [Releasing packages](docs/releasing.md)
- [Splitting packages](docs/splitting.md), including how to add a package
- [Settings of split repositories](docs/repository-settings.md)
- [Documentation website](docs/website.md)
