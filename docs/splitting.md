# Splitting packages

Each package is developed in `packages/<package>` and published from its own split repository. The split repository
contains the history of only that directory. Do not commit to it directly: such a commit blocks further updates.

| Package          | Split repository                                                                              |
|------------------|-----------------------------------------------------------------------------------------------|
| `par/comparison` | [`php-addition-repository/comparison`](https://github.com/php-addition-repository/comparison) |

## How it works

The [Split workflow](https://github.com/php-addition-repository/main/actions/workflows/split.yml) runs `bin/split update`
after every push to `main`. It only fast-forwards `main` in the split repository. When that branch has commits that are
not in the split, the workflow fails and changes nothing. It never touches tags.

The workflow can also be started by hand with one of these operations:

| Operation  | Effect                                                                                        |
|------------|-----------------------------------------------------------------------------------------------|
| `check`    | Reports the state and verifies write access. Changes nothing.                                 |
| `update`   | Fast-forwards the split branch.                                                               |
| `migrate`  | Backs up the split branch, then replaces its history. Needs `expected_head`.                  |
| `rollback` | Backs up the split branch, then restores a backup. Needs `expected_head` and `backup_branch`. |

`migrate` and `rollback` replace history. Filling in `expected_head`, the full commit id that the split branch has now,
is the explicit authorization to do so. They stop without changing anything when:

- the split branch is not at `expected_head`, or moves during the operation;
- the split branch is protected, or its protection cannot be determined;
- write access is missing;
- the backup cannot be stored. The backup and the replacement are one atomic push, so neither happens without the other.

## Prerequisites

The workflow needs a deploy key, which gives write access to a single repository. Without it, a push to `main` only
shows a warning and the package is not split.

1. Create a key pair without a passphrase, outside any repository:

   ```sh
   ssh-keygen -t ed25519 -N '' -C 'par/main split' -f comparison-deploy-key
   ```

2. Add `comparison-deploy-key.pub` as a
   [deploy key of the split repository](https://github.com/php-addition-repository/comparison/settings/keys/new) and
   select "Allow write access".
3. Create the environment `split` in the
   [settings of this repository](https://github.com/php-addition-repository/main/settings/environments). Limit its
   deployment branches to `main`, so that a pull request cannot use the key.
4. Add the contents of `comparison-deploy-key` to that environment as the secret `COMPARISON_DEPLOY_KEY`.
5. Delete both local files.
6. Run the workflow with `check`. It must report `Write access: yes`.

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
`git` with `git subtree`, `curl` and `jq`. `bin/split` has no default destination, so it cannot reach a live repository
unless `SPLIT_REMOTE_BASE` points to one.
