// Version labels for the packages. See "Versions" in docs/website.md.
import { existsSync, readFileSync } from 'node:fs'
import { join } from 'node:path'

const website = join(import.meta.dirname, '..')
const number = '\\d+\\.\\d+\\.\\d+'

/** Returns the released versions in a changelog, and whether it lists changes that are not released yet. */
export function parseChangelog(changelog) {
  const unreleased = changelog.match(/^## \[Unreleased\]$(.*?)(?=^## |^\[|(?![^]))/ms)?.[1] ?? ''

  return {
    released: [...changelog.matchAll(new RegExp(`^## \\[(${number})\\] - \\d{4}-\\d{2}-\\d{2}`, 'gm'))].map((match) => match[1]),
    hasUnreleasedChanges: /^- /m.test(unreleased),
  }
}

/** Returns whether the version is released. Throws when that is impossible according to the changelog. */
export function isReleased(version, { released, hasUnreleasedChanges }) {
  if (!new RegExp(`^${number}$`).test(version)) {
    throw new Error(`"${version}" is not a version such as 0.1.0.`)
  }
  if (released.includes(version)) {
    return true
  }
  if (released.some((other) => compare(other, version) > 0)) {
    throw new Error(`Version ${version} is not in the changelog, which already has a newer version.`)
  }
  if (!hasUnreleasedChanges) {
    throw new Error(`Version ${version} is not in the changelog, which has no unreleased changes either.`)
  }

  return false
}

function compare(a, b) {
  return a.localeCompare(b, 'en', { numeric: true })
}

/** Returns the HTML of the label for a version of a package. */
export function badge(packageName, version) {
  const changelog = readFileSync(join(website, '../packages', packageName, 'CHANGELOG.md'), 'utf8')

  return isReleased(version, parseChangelog(changelog))
    ? `<span class="VPBadge info">Since ${version}</span>`
    : '<span class="VPBadge warning">Unreleased</span>'
}

/** Returns the label of a page, such as "types/result", from the version after its title. */
export function pageBadge(page) {
  const version = readFileSync(join(website, `${page}.md`), 'utf8').match(/^# .*\{since=(\S+)\}$/m)?.[1]
  if (version === undefined) {
    throw new Error(`The title of ${page}.md has no version. Add one, such as {since=0.1.0}.`)
  }

  return badge(page.split('/')[0], version)
}

/** Adds the sidebar label to a page that is not released yet. */
export function withPageBadge(item) {
  if (item.link.endsWith('/')) {
    return item // The overview of a package has no version.
  }
  const html = pageBadge(item.link.slice(1))

  return html.includes('Unreleased') ? { ...item, text: `${item.text} ${html}` } : item
}

/** Markdown plugin that labels headings with {since=...}, and replaces <Since page="..." />. */
export function versionLabels(md) {
  md.core.ruler.push('version_labels', ({ tokens, env, Token }) => {
    // VitePress also renders fragments, such as the title of a warning, without a path.
    const [packageName, file] = (env.relativePath ?? '').split('/')
    const isPackage = file !== undefined && existsSync(join(website, '../packages', packageName))

    tokens.forEach((token, index) => {
      if (token.type === 'heading_open' && isPackage && file !== 'index.md') {
        addHeadingBadge(token, tokens[index + 1])
      }
      for (const child of token.children ?? []) {
        const page = child.type === 'html_inline' && child.content.match(/^<Since page="([^"]+)" \/>$/)?.[1]
        if (page) {
          child.content = pageBadge(page)
        }
      }
    })

    function addHeadingBadge(heading, title) {
      const version = heading.attrGet('since')
      if (version === null) {
        // The sections of a "why" page are not features themselves.
        if (heading.tag !== 'h1' && file.startsWith('why-')) {
          return
        }
        throw new Error(`"${title.content}" in ${env.relativePath} has no version. Add one, such as {since=0.1.0}.`)
      }

      heading.attrs = heading.attrs.filter(([name]) => name !== 'since')
      const html = new Token('html_inline', '', 0)
      html.content = ` ${badge(packageName, version)}`
      const anchor = title.children.findIndex((child) => child.attrGet('class') === 'header-anchor')
      title.children.splice(anchor === -1 ? title.children.length : anchor, 0, html)
    }
  })
}

/** Renders a page for the search index, where the labels would become part of the titles. */
export function renderWithoutBadges(source, env, md) {
  return md.render(source, env).replace(/ ?<span class="VPBadge .*?<\/span>/g, '')
}
