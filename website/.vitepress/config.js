import { defineConfig } from 'vitepress'
import { renderWithoutBadges, versionLabels, withPageBadge } from './versions.js'

const repository = 'https://github.com/php-addition-repository/main'

// The site is served from https://php-addition-repository.github.io/main/.
const base = '/main/'

export default defineConfig({
  title: 'PHP Addition Repository',
  description: 'Small, independent PHP libraries for everyday logic.',
  lang: 'en',
  base,
  // VitePress does not add the base to links in the head.
  head: [
    ['link', { rel: 'icon', href: `${base}favicon.png`, type: 'image/png', sizes: '48x48' }],
    ['link', { rel: 'icon', href: `${base}favicon.svg`, type: 'image/svg+xml', sizes: 'any' }],
    ['link', { rel: 'apple-touch-icon', href: `${base}apple-touch-icon.png` }],
  ],
  cleanUrls: true,
  markdown: { config: versionLabels },
  themeConfig: {
    logo: { light: '/logo.svg', dark: '/logo-dark.svg', alt: '' },
    nav: [
      { text: 'Get started', link: '/getting-started' },
      {
        text: 'Packages',
        items: [
          { text: 'par/comparison', link: '/comparison/' },
          { text: 'par/types', link: '/types/' },
          { text: 'par/collections', link: '/collections/' },
          { text: 'par/stream', link: '/stream/' },
          { text: 'par/time', link: '/time/' },
        ],
      },
    ],
    sidebar: [
      { text: 'Introduction', items: [{ text: 'Get started', link: '/getting-started' }] },
      {
        text: 'par/comparison',
        items: [
          { text: 'Overview', link: '/comparison/' },
          { text: 'Why equality by value?', link: '/comparison/why-equality' },
          { text: 'Ordering', link: '/comparison/ordering' },
          { text: 'Sorting', link: '/comparison/sorting' },
          { text: 'Equality', link: '/comparison/equality' },
          { text: 'Hashing', link: '/comparison/hashing' },
          { text: 'Comparing mixed values', link: '/comparison/values' },
        ].map(withPageBadge),
      },
      {
        text: 'par/types',
        items: [
          { text: 'Overview', link: '/types/' },
          { text: 'Why use Optional?', link: '/types/why-optional' },
          { text: 'Optional', link: '/types/optional' },
          { text: 'Why use Result?', link: '/types/why-result' },
          { text: 'Result', link: '/types/result' },
        ].map(withPageBadge),
      },
      {
        text: 'par/collections',
        items: [
          { text: 'Overview', link: '/collections/' },
          { text: 'Mutable or immutable?', link: '/collections/mutability' },
          { text: 'Sequences', link: '/collections/sequences' },
          { text: 'Sets', link: '/collections/sets' },
          { text: 'Maps', link: '/collections/maps' },
          { text: 'Sorted sets and maps', link: '/collections/sorted' },
          { text: 'Queues', link: '/collections/queues' },
          { text: 'Streams', link: '/collections/streams' },
        ].map(withPageBadge),
      },
      {
        text: 'par/stream',
        items: [
          { text: 'Overview', link: '/stream/' },
          { text: 'How streams work', link: '/stream/how-streams-work' },
          { text: 'Steps and results', link: '/stream/methods' },
        ].map(withPageBadge),
      },
      {
        text: 'par/time',
        items: [
          { text: 'Overview', link: '/time/' },
          { text: 'Dates', link: '/time/dates' },
          { text: 'Months, years and weekdays', link: '/time/months-and-years' },
          { text: 'Today and clocks', link: '/time/clocks' },
        ].map(withPageBadge),
      },
    ],
    outline: [2, 3],
    search: { provider: 'local', options: { _render: renderWithoutBadges } },
    socialLinks: [{ icon: 'github', link: repository }],
    editLink: { pattern: `${repository}/edit/main/website/:path`, text: 'Edit this page on GitHub' },
    footer: { message: 'Released under the MIT License.' },
  },
})
