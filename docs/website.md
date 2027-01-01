# Documentation website

The website is built with [VitePress](https://vitepress.dev) from the Markdown files in [`website`](../website). After a
merge to `main` that changes that directory, the
[Website workflow](https://github.com/php-addition-repository/main/actions/workflows/website.yml) publishes it on
<https://php-addition-repository.github.io/main/>. CI builds the website for every pull request and fails on dead links
between pages.

The website describes the code on `main`. Mention the version when you document something that is not released yet.

## Local preview

This needs Node.js 20 or newer:

```sh
cd website
npm install
npm run dev
```

`package.json` overrides the Vite version, because the one that VitePress 1 asks for has known vulnerabilities in its
development server. Remove the override when VitePress itself requires a patched version.

## Examples

Examples are PHP files in `website/examples`, so that `composer test`, `composer analyse` and `composer style:check`
cover them. A page includes a part of a file by the name of its region:

```md
<<< @/examples/comparison/values.php#equals
```

Write the output of a line after `// =>`. `tests/DocumentationExamplesTest.php` runs every file and compares these
comments, in order, with the lines that the file really prints.

## Logo

The logo files are in `website/public`, each with a light and a dark version: `logo.svg` (`php+`) for the home page and
`logo-small.svg` (`<?+`) for the navigation bar. `favicon.svg` (`<+`) holds both colour schemes. When you change it, export
`favicon.png` (48 pixels) and `apple-touch-icon.png` (180 pixels, on a white background) again.

The letters are drawn for this project in the style of the PHP logo. Do not replace them with outlines of the
[original logo](https://www.php.net/download-logos.php), because its CC BY-SA 4.0 licence would then apply.

## Adding a package

1. Add the pages in `website/<package>` and the examples in `website/examples/<package>`.
2. Add the package to `nav` and `sidebar` in `website/.vitepress/config.js`.
3. Add it to `website/index.md` and the tables in `website/getting-started.md` and `README.md`.
4. Keep the README of the package short: what it is for, installation, one example, and links to the website. Use full
   URLs, because Packagist and the split repository show the README as well.

## Prerequisites

An administrator sets the source under "Build and deployment" to "GitHub Actions" once, in the
[Pages settings](https://github.com/php-addition-repository/main/settings/pages). Until then, the workflow fails at the
deployment step.
