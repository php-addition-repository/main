# PHP Compatibility and Deployment Versions

The project supports PHP 8.3 and newer PHP 8.x releases, declares that compatibility floor in Composer, and tests PHP
8.3, 8.4, 8.5, and 8.6 in CI. Deployments target PHP 8.5. Keeping the supported floor separate from the deployment
target preserves compatibility with PHP 8.3 users while running production on a newer supported branch.
