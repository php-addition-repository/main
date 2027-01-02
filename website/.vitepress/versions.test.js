import assert from 'node:assert/strict'
import { test } from 'node:test'
import { isReleased, parseChangelog } from './versions.js'

const changelog = (unreleased) => `# Changelog

## [Unreleased]
${unreleased}
## [0.10.0] - 2027-02-01

### Added

- Something.

## [0.1.0] - 2027-01-01

[Unreleased]: https://example.com
`
const pending = parseChangelog(changelog('\n### Added\n\n- Something new.\n'))
const empty = parseChangelog(changelog(''))

test('a version with a date in the changelog is released', () => {
  assert.equal(isReleased('0.1.0', pending), true)
  assert.equal(isReleased('0.10.0', empty), true)
})

test('a new feature is unreleased', () => {
  assert.equal(isReleased('unreleased', pending), false)
})

test('a package without releases is unreleased', () => {
  assert.equal(isReleased('unreleased', parseChangelog('## [Unreleased]\n\n- Something.\n')), false)
})

test('an unreleased feature is refused when the changelog has no unreleased changes', () => {
  assert.throws(() => isReleased('unreleased', empty), /no unreleased changes/)
})

test('a version that is not in the changelog is refused', () => {
  assert.throws(() => isReleased('0.9.0', pending), /not in the changelog/)
  assert.throws(() => isReleased('0.11.0', pending), /not in the changelog/)
  assert.throws(() => isReleased('next', pending), /not in the changelog/)
})
