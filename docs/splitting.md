# Splitting packages

Each package is developed in `packages/<package>` and published from its own split repository. The split repository
contains the history of only that directory. Do not commit to it directly: such a commit blocks further updates.

| Package           | Split repository                                                                                |
|-------------------|-------------------------------------------------------------------------------------------------|
| `par/collections` | [`php-addition-repository/collections`](https://github.com/php-addition-repository/collections) |
| `par/comparison`  | [`php-addition-repository/comparison`](https://github.com/php-addition-repository/comparison)   |
| `par/stream`      | [`php-addition-repository/stream`](https://github.com/php-addition-repository/stream)           |
| `par/types`       | [`php-addition-repository/types`](https://github.com/php-addition-repository/types)             |

## How it works

The [Split workflow](https://github.com/php-addition-repository/main/actions/workflows/split.yml) runs `bin/split update`
after every push to `main`. It only fast-forwards `main` in the split repository. When that branch has commits that are
not in the split, the workflow fails and changes nothing. Updates never touch tags. After the updates, the workflow
publishes new versions; see [Releasing packages](releasing.md).

Packages are updated independently, so a failure for one does not stop the others. The workflow can also be started by
hand for one package, with one of these operations:

| Operation  | Effect                                                                                        |
|------------|-----------------------------------------------------------------------------------------------|
| `check`    | Reports the state and verifies write access. Changes nothing.                                 |
| `update`   | Fast-forwards the split branch.                                                               |
| `release`  | Publishes a release tag; see [Releasing packages](releasing.md). Needs `tag`.                 |
| `migrate`  | Backs up the split branch, then replaces its history. Needs `expected_head`.                  |
| `rollback` | Backs up the split branch, then restores a backup. Needs `expected_head` and `backup_branch`. |

`migrate` and `rollback` replace history. Filling in `expected_head`, the full commit id that the split branch has now,
is the explicit authorization to do so. They stop without changing anything when:

- the split branch is not at `expected_head`, or moves during the operation;
- the split branch is protected, or its protection cannot be determined;
- write access is missing;
- the backup cannot be stored. The backup and the replacement are one atomic push, so neither happens without the other.

## Prerequisites

The workflow signs in as a GitHub App owned by the organization. The app trusts this one workflow file on `main` through
[workload federation](https://docs.github.com/en/apps/creating-github-apps/registering-a-github-app/creating-a-workload-federation-policy-for-a-github-app),
so there is no private key to store. Each run gets a token that expires within an hour and can only write the contents
of one split repository. Until the app is configured, a push to `main` only shows a warning and the package is not split.

An owner of the organization sets this up once:

1. Register the app with
   [this prefilled form](https://github.com/organizations/php-addition-repository/settings/apps/new?name=par-split&url=https://github.com/php-addition-repository/main&webhook_active=false&public=false&contents=write).
   The only permission it needs is "Contents: Read and write", and it must be installable only on this account. App names
   are unique across GitHub, so choose another one if `par-split` is taken.
2. On the page of the new app, choose "Install App", install it on `php-addition-repository`, and select only the split
   repositories.
3. On the same page, open "Credentials", then "Workload federation", and create a policy:

   | Field          | Value                          |
   |----------------|--------------------------------|
   | Issuer         | GitHub Actions                 |
   | Repository     | `php-addition-repository/main` |
   | Workflow file  | `.github/workflows/split.yml`  |
   | Branch         | `main`                         |
   | Trigger events | `push` and `workflow_dispatch` |

4. Copy the client ID of the app into a
   [new repository variable](https://github.com/php-addition-repository/main/settings/variables/actions/new) named
   `SPLIT_APP_CLIENT_ID`. It is not a secret.
5. Run the [Split workflow](https://github.com/php-addition-repository/main/actions/workflows/split.yml) with `check`
   for each package. It must report `Write access: yes`. The error `Federated credential authentication failed` means
   that the policy does not match the values above.

Workload federation is a public preview. If GitHub changes or withdraws it, generate a private key for the app, store it
as a secret, and pass it to `actions/create-github-app-token` as `private-key`.

## Adding a package

A package can be split when its directory has a `composer.json`, `LICENSE`, `README.md` and `CHANGELOG.md`.

1. Create a **public** repository named after the package directory in the organization, without a README, license or
   `.gitignore`. The first update then creates `main`. A repository that already has commits must be
   [migrated](#migrating-an-existing-repository) instead.
2. Add the repository to the
   [installations](https://github.com/organizations/php-addition-repository/settings/installations) of both GitHub Apps:
   the Split app and the [settings app](repository-settings.md#prerequisites).
3. In one pull request, add the package to:
   - the `package` options and the matrix in `.github/workflows/split.yml`;
   - `.github/repository-settings.json`, which also makes its releases automatic;
   - the table at the top of this page.
4. Merge it only after steps 1 and 2. Otherwise the split of this package fails, and the settings workflow fails for
   every repository. After the merge, both workflows publish the package and apply the settings.
5. [Release](releasing.md) the first version and register the package on Packagist.
6. Add the package to the [documentation website](website.md#adding-a-package).

## Migrating an existing repository

`php-addition-repository/comparison` existed before the split and has an unrelated history. It must be migrated once.
Until then, `update` fails and `check` reports `State: diverged`.

1. Announce the migration if others use the repository; see the impact below.
2. Run `check` and inspect the commit shown after `Remote:`. This is the commit that will be replaced.
3. Run `migrate` with that commit as `expected_head`.
4. Run `check` again. It must report `State: current`.

The old head stays available as the branch `backup/main-<commit>`. Do not delete that branch while anyone may still
depend on the old version.

### Impact on existing consumers

- The API changes incompatibly. `Comparable::compare()` accepts a `Comparable` and `Equable::equals()` accepts a
  `?Equable`, where both used to accept `mixed`. Existing implementations must be adapted.
- Projects that require `dev-main` get the new API at their next `composer update`. An existing `composer.lock` keeps
  working, because the backup branch retains the locked commit. To stay on the old version, require
  `dev-backup/main-<commit>`.
- Existing clones cannot pull. Clone again, or run `git fetch && git reset --hard origin/main` after saving local work.

## Rolling back

1. Run `check` and note the commit shown after `Remote:`.
2. Run `rollback` with that commit as `expected_head` and the `backup/main-<commit>` branch as `backup_branch`.

The replaced commit gets a backup branch as well, so a rollback can itself be undone. After a rollback, updates fail
until the repository is migrated again. Disable the workflow in the meantime to avoid a failure after every merge.

Consumers that already installed the new version must run `composer update` again.

## Local testing

`tests/SplitTest.php` runs `bin/split` against temporary repositories on disk and is part of `composer test`. It needs
`git` with `git subtree`, `curl`, `jq` and `composer`. `bin/split` has no default destination, so it cannot reach a live repository
unless `SPLIT_REMOTE_BASE` points to one.
