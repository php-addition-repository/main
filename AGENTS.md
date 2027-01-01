## Agent skills

### Commit messages

All commits created by AI agents must follow the Conventional Commits format:

```text
<type>(optional scope): <description>
```

Use a recognized type such as `feat`, `fix`, `docs`, `style`, `refactor`, `test`, `build`, `ci`, `chore`, or `revert`. Keep the
description concise and imperative. Add `!` after the type or scope for a breaking change, and explain it with a `BREAKING CHANGE:`
footer when needed. Examples: `feat(parser): support nested expressions` and `docs: clarify installation steps`.

### Changelogs

When a change is noticeable to users of a package, update `packages/<package>/CHANGELOG.md` under `Unreleased` in the
same pull request. A new package needs its own changelog. See "Changelogs" in `CONTRIBUTING.md` for the format.

### Documentation website

When a change affects how users use a package, update its pages in `website` in the same pull request. See
`docs/website.md`.

### Issue tracker

Issues are tracked in GitHub Issues for `php-addition-repository/main`. See `docs/agents/issue-tracker.md`.

### Triage labels

Use the default five-role triage vocabulary. See `docs/agents/triage-labels.md`.

### Domain docs

This repository uses a single-context domain documentation layout. See `docs/agents/domain.md`.

### Project facts

At the start of each task, read `docs/agents/project-facts.md` and follow its criteria when adding, updating, or removing
facts.
