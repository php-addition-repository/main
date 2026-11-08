# PHP Additional Repository

## Development checks

The workspace enforces PSR-12 formatting with PHP-CS-Fixer and runs PHPStan at level 8 against PHP 8.3. These checks
cover PHP files throughout the repository, including future package source and tests; dependencies, IDE metadata, and
generated caches are excluded.

```sh
composer install
composer style:check
composer style:fix
composer analyse
```
