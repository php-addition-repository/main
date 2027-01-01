# Settings of split repositories

The settings of the [split repositories](splitting.md) are kept in
[`.github/repository-settings.json`](../.github/repository-settings.json). `defaults` applies to every repository listed
under `repositories`, and a repository can override it. Issues, pull requests, projects and the wiki are turned off,
because all work happens in this repository.

Only `description`, `homepage`, `has_issues`, `has_projects`, `has_pull_requests` and `has_wiki` can be managed.
`bin/repository-settings` refuses other settings, so it cannot rename, hide or archive a repository.

## Changing settings

Change the file in a pull request. After the merge, the
[Repository settings workflow](https://github.com/php-addition-repository/main/actions/workflows/repository-settings.yml)
applies it to every listed repository and verifies the result.

Settings that somebody changes on GitHub itself stay that way until the next run. Start the workflow by hand with
`check` to see such differences (the run fails when there are any), or with `apply` to undo them.

An administrator of the split repository can do the same locally with `jq` and the [GitHub CLI](https://cli.github.com):

```shell
bin/repository-settings check comparison
bin/repository-settings apply comparison
```

## Prerequisites

The workflow signs in as its own GitHub App, through the same
[workload federation](splitting.md#prerequisites) as the Split workflow. Changing settings requires the "Administration"
permission, which **also allows deleting the repository**. That is why this app is separate from the Split app, trusts
only this workflow file on `main`, and must be installed only on split repositories, never on
`php-addition-repository/main`. Review changes to the workflow and the script with that in mind.

Until the app is configured, the workflow only shows a warning. An owner of the organization sets this up once, after
the workflow exists on `main`:

1. Register the app with
   [this prefilled form](https://github.com/organizations/php-addition-repository/settings/apps/new?name=par-settings&url=https://github.com/php-addition-repository/main&webhook_active=false&public=false&administration=write).
   The only permission it needs is the repository permission "Administration: Read and write", and it must be installable
   only on this account. Choose another name if `par-settings` is taken.
2. On the page of the new app, choose "Install App", install it on `php-addition-repository`, and select only the split
   repositories.
3. On the same page, open "Credentials", then "Workload federation", and create a policy:

   | Field          | Value                                       |
   |----------------|---------------------------------------------|
   | Issuer         | GitHub Actions                              |
   | Repository     | `php-addition-repository/main`              |
   | Workflow file  | `.github/workflows/repository-settings.yml` |
   | Branch         | `main`                                      |
   | Trigger events | `push` and `workflow_dispatch`              |

4. Copy the client ID of the app into a
   [new repository variable](https://github.com/php-addition-repository/main/settings/variables/actions/new) named
   `SETTINGS_APP_CLIENT_ID`. It is not a secret.
5. Run the workflow with `check` to see what will change, and then with `apply`.

## Adding a repository

The repository must already exist. First add it to the installation of the app, then add the package under
`repositories` with at least a `description` and a `homepage`. See
[Adding a package](splitting.md#adding-a-package) for all steps.
