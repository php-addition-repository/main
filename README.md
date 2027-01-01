# PHP Additional Repository

## Development checks

The workspace enforces PSR-12 formatting with PHP-CS-Fixer and runs PHPStan at level 8 against PHP 8.3. These checks
cover PHP files throughout the repository, including future package source and tests; dependencies, IDE metadata, and
generated caches are excluded.

```sh
composer install
composer test
composer style:check
composer style:fix
composer analyse
```

## Composer workspace

The workspace resolves local packages from `packages/*` through a Composer path repository. Installable package source
is developed independently from this root project; the root requires packages only for development and test tooling.

The first package is [`par/comparison`](packages/comparison/README.md), which provides the `Comparable` and `Equable`
contracts, the `Order` enum, `IncomparableException`, and the `Values` equality helpers. Its documentation includes
installation and consumer examples.

Packages are developed here and published from their own read-only repositories. See
[Splitting packages](docs/splitting.md), [Releasing packages](docs/releasing.md) and
[Settings of split repositories](docs/repository-settings.md).

[`par/types`](packages/types/README.md) provides the generic `Optional` type for values that may be absent. It depends on
`par/comparison` for equality.

## Documentation website

The user documentation of all packages is in [`website`](website) and is published on
<https://php-addition-repository.github.io/main/>. See [Documentation website](docs/website.md).

## Changelogs

Packages are versioned independently, so each package has its own changelog:

- [`par/comparison`](packages/comparison/CHANGELOG.md)
- [`par/types`](packages/types/CHANGELOG.md)

Add a line under `Unreleased` in the same pull request as a change that users of the package will notice. Use the
sections of [Keep a Changelog](https://keepachangelog.com/en/1.1.0/): `Added`, `Changed`, `Deprecated`, `Removed`,
`Fixed` and `Security`. Leave out internal changes such as tests, CI and refactoring.

[Releasing packages](docs/releasing.md) describes how `Unreleased` becomes a version.
