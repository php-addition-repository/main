# Documentation website

The website is built with [VitePress](https://vitepress.dev) from the Markdown files in [`website`](../website). After a
merge to `main` that changes that directory, the
[Website workflow](https://github.com/php-addition-repository/main/actions/workflows/website.yml) publishes it on
<https://php-addition-repository.github.io/main/>. CI builds the website for every pull request and fails on dead links
between pages and on features without a version.

The website describes the code on `main`, including features that are not released yet. See [Versions](#versions).

## Local preview

This needs Node.js 20 or newer:

```sh
cd website
npm install
npm run dev
```

`package.json` overrides the Vite version, because the one that VitePress 1 asks for has known vulnerabilities in its
development server. Remove the override when VitePress itself requires a patched version.

## Versions

Write the version in which a feature appears after its heading, once:

```md
### Turning into a result {since=0.2.0}
```

The website shows "Since 0.2.0" when the changelog of the package has a date for that version, and "Unreleased" until
then. A release therefore needs no changes here. Use the version that the next release is expected to get.

- Every heading on a page of a package needs a version, except on the overview (`index.md`). On a `why-` page only the
  title needs one.
- Give a method that you add to an existing page its own heading. Under an existing heading, it would seem to be as old
  as the rest of that section, and the build cannot detect that.
- The sidebar takes the label of an unreleased page from its title. To show the label elsewhere, such as in a table, use
  `<Since page="types/result" />`.

The build fails when a version is missing, and when it can no longer be right: the changelog skipped it, or nothing is
unreleased any more. Then the release got another version, so correct it in the pages.

## Examples

Examples are PHP files in `website/examples`, so that `composer test`, `composer analyse` and `composer style:check`
cover them. A page includes a part of a file by the name of its region:

```md
<<< @/examples/comparison/values.php#equals
```

Write the output of a line after `// =>`. `tests/DocumentationExamplesTest.php` runs every file and compares these
comments, in order, with the lines that the file really prints.

## Logo

The logo files are in `website/public`. `logo.svg` and `logo-dark.svg` (`php+`) are for the home page and the navigation
bar, in light and dark mode. `favicon.svg` (`p+`) holds both colour schemes. When you change it, export `favicon.png`
(48 pixels) and `apple-touch-icon.png` (180 pixels, on a white background) again.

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
