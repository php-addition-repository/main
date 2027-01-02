# Releasing packages

Each package has its own versions. Pushing the tag `<package>/v<version>` to this repository, such as
`comparison/v0.1.0`, publishes `v0.1.0` in the [split repository](splitting.md) of that package. Other packages are not
affected.

**A release cannot be undone.** Composer locks and caches published versions, so never move or delete a published tag.
Fix a mistake with a new version.

## Prerequisites

- The package is split automatically, and `check` in the
  [Split workflow](https://github.com/php-addition-repository/main/actions/workflows/split.yml) reports
  `Write access: yes`. See [Splitting packages](splitting.md#prerequisites). Releases need no other credentials.
- You can push tags to `php-addition-repository/main`.
- Every `par/*` package that this package requires is already released in a version that satisfies its constraint. For
  example, release `par/comparison` before a version of `par/types` that needs it. The workflow does not check this.
- `composer require` finds the package only after it is registered on [Packagist](https://packagist.org) with the URL of
  the split repository. Until then, consumers must add that repository to their `composer.json` as a `vcs` repository.

## Releasing a version

1. Choose the version according to [Semantic Versioning](https://semver.org). Before `1.0.0`, raise the minor version for
   incompatible changes. Prereleases look like `1.0.0-alpha.1`, `1.0.0-beta.1` or `1.0.0-rc.1`.
2. Prepare the release, and open a pull request with the result:

   ```shell
   bin/prepare-release comparison 0.2.0
   ```

   This updates:
   - the changelog of the package: `Unreleased` becomes the version with the date of today, below a new empty
     `Unreleased` section, and the links at the bottom are updated;
   - the [labels on the website](website.md#versions): `{since=unreleased}` becomes `{since=0.2.0}`;
   - the version and constraint of the package in the root `composer.json`, and `composer.lock`.

   It changes nothing when Composer cannot install the new version. That happens when another package does not allow it
   yet, for example when `par/types` requires `par/comparison` `^0.1` and you release `0.2.0`. First change that
   constraint, such as to `^0.1 || ^0.2`, and mention it in the changelog of that package.

   Prepare a prerelease by hand. Keep the labels on the website `unreleased` until the final version.
3. Merge the pull request after CI passes, and tag the merge commit:

   ```shell
   git fetch origin main
   git log -1 origin/main # must be the merge commit of the pull request
   git tag comparison/v0.1.0 origin/main
   git push origin comparison/v0.1.0
   ```

4. Wait for the [Release workflow](https://github.com/php-addition-repository/main/actions/workflows/release.yml). It
   starts `release` in the Split workflow and fails when that fails.
5. Check that the version is listed under the tags of the split repository.

## When a release is refused

The release stops without changing the split repository when:

- the tag is not `<package>/v<major>.<minor>.<patch>`, optionally with `-alpha.N`, `-beta.N` or `-rc.N`;
- the tagged commit is not on `main`;
- the changelog has no section for the version at the tagged commit;
- the split repository already has that version with other contents. Existing tags are never replaced;
- the split repository has commits that are not in the split.

If the version is not in the split repository, nothing was published. After a temporary failure, run `release` in the
Split workflow with the same package and tag. When the tagged commit itself is wrong, delete the tag here with
`git push --delete origin <tag>` and `git tag --delete <tag>`, fix the problem, and tag again.

Releasing a version that is already published from the same contents changes nothing, so repeating a release is safe.

## Local testing

`tests/SplitTest.php` releases to temporary repositories on disk and installs the result in a separate Composer project.
It never contacts a live repository. See [Splitting packages](splitting.md#local-testing).
