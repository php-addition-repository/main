# Releasing packages

Each package has its own versions, and one pull request can release several packages. **Merging it publishes them**: the
[Split workflow](https://github.com/php-addition-repository/main/actions/workflows/split.yml) publishes the newest version
in each changelog when that is not published yet. It publishes `v0.1.0` in the [split repository](splitting.md) of the
package, and creates the tag and GitHub release `<package>/v0.1.0` in this repository. Other packages are not affected.

**A release cannot be undone.** Composer locks and caches published versions, so never move or delete a published tag.
Fix a mistake with a new version.

## Prerequisites

- The package is split automatically, and `check` in the
  [Split workflow](https://github.com/php-addition-repository/main/actions/workflows/split.yml) reports
  `Write access: yes`. See [Splitting packages](splitting.md#prerequisites). Releases need no other credentials.
- `composer require` finds the package only after it is registered on [Packagist](https://packagist.org) with the URL of
  the split repository. Until then, consumers must add that repository to their `composer.json` as a `vcs` repository.

## Releasing a version

1. Choose the versions according to [Semantic Versioning](https://semver.org). Before `1.0.0`, raise the minor version for
   incompatible changes.
2. Run `composer install`, fetch the tags with `git fetch --tags`, and prepare every package that you want to release, in
   any order:

   ```shell
   bin/prepare-release comparison 0.3.0 types 0.4.0
   ```

   For each package, this updates:
   - the changelog: `Unreleased` becomes the version with the date of today, below a new empty `Unreleased` section, and
     the links at the bottom are updated;
   - the [labels on the website](website.md#versions): `{since=unreleased}` becomes `{since=0.3.0}`;
   - the version and constraint in the root `composer.json`, and `composer.lock`;
   - its constraints for the other packages in the release, when they do not allow the new versions yet. The changelog then
     mentions the new requirement.

   It changes nothing when a package that you did not list does not allow a new version. Release that package as well, or
   first widen its constraint. Also read the notes that it prints about other packages that may need a release.
3. Open a pull request with the title that the script prints, such as `Release comparison 0.3.0 and types 0.4.0`, and list
   the versions at the top of the description. The summary of the CI job `Releases` shows what a merge publishes. The job
   fails when a package requires a version that is not published and not in the pull request.
4. Merge the pull request after CI passes. Nothing else is needed: packages are published after the packages that they
   require.
5. Check that the run of the Split workflow for the merge succeeded. The summary of its job `Publish releases` lists the
   result for each package.

Prepare a prerelease by hand, with a changelog section such as `## [1.0.0-beta.1] - 2027-01-31`. Prereleases end in
`-alpha.N`, `-beta.N` or `-rc.N`. Keep the labels on the website `unreleased` until the final version.

## When publishing fails

When one package fails, the packages in the same release that require it are skipped. All others are published. Nothing is
published for a package when:

- its split repository already has that version with other contents. Existing tags are never replaced;
- its split repository has commits that are not in the split;
- the Split app has no write access.

Solve the cause, then choose "Re-run failed jobs" in the failed run. The next merge to `main` also tries again. Both
publish the commit that added the version to the changelog, not later changes, and skip what is already published.

To cancel a version that is not published, revert the pull request. To publish another commit for it, push the tag by hand:

```shell
git tag comparison/v0.3.0 <commit>
git push origin comparison/v0.3.0
```

The commit must be on `main` and have the changelog section. The
[Release workflow](https://github.com/php-addition-repository/main/actions/workflows/release.yml) then starts `release` in
the Split workflow for that tag. This does not check the order of the packages. It is also the way to publish a version
that is no longer the newest in its changelog.

If a package is published but its tag or GitHub release in this repository could not be created, the run also fails. Run it
again, or create the tag by hand as above.

## Local testing

`tests/SplitTest.php` releases to temporary repositories on disk and installs the result in a separate Composer project.
`tests/PublishReleasesTest.php` publishes several packages to such repositories. They never contact a live repository. See
[Splitting packages](splitting.md#local-testing).

To see what is not published yet, without changing anything:

```shell
SPLIT_REMOTE_BASE=https://github.com/php-addition-repository bin/pending-releases
```
