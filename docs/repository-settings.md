# Settings of split repositories

The settings of the [split repositories](splitting.md) are kept in
[`.github/repository-settings.json`](../.github/repository-settings.json). `defaults` applies to every repository listed
under `repositories`, and a repository can override it. Issues, pull requests, projects and the wiki are turned off,
because all work happens in this repository.

Only `description`, `homepage`, `has_issues`, `has_projects`, `has_pull_requests` and `has_wiki` can be managed.
`bin/repository-settings` refuses other settings, so it cannot rename, hide or archive a repository.

## Changing settings

1. Change the file in a pull request and merge it. Merging alone does not change anything on GitHub.
2. On an up-to-date `main`, review the differences:

   ```shell
   bin/repository-settings check comparison
   ```

3. Apply them:

   ```shell
   bin/repository-settings apply comparison
   ```

This needs `jq` and the [GitHub CLI](https://cli.github.com), signed in as an administrator of the split repository.
`check` also shows settings that somebody changed on GitHub itself; `apply` changes them back.

## Why this is not automatic

Changing settings requires the "Administration: write" permission, which also allows deleting the repository. No
workflow holds that permission. The app of the Split workflow can only write contents and must stay that way.

## Adding a repository

Add the package under `repositories`, with at least a `description` and a `homepage`. The repository must already exist.
