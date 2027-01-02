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

test('a newer version is unreleased', () => {
  assert.equal(isReleased('0.11.0', pending), false)
})

test('a package without releases is unreleased', () => {
  assert.equal(isReleased('0.1.0', parseChangelog('## [Unreleased]\n\n- Something.\n')), false)
})

test('a skipped version is refused', () => {
  assert.throws(() => isReleased('0.9.0', pending), /already has a newer version/)
})

test('a newer version is refused when nothing is unreleased', () => {
  assert.throws(() => isReleased('0.11.0', empty), /no unreleased changes/)
})

test('an invalid version is refused', () => {
  assert.throws(() => isReleased('next', pending), /not a version/)
})
