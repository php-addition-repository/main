import { defineConfig } from 'vitepress'

const repository = 'https://github.com/php-addition-repository/main'

export default defineConfig({
  title: 'PHP Addition Repository',
  description: 'Small, independent PHP libraries for everyday logic.',
  lang: 'en',
  // The site is served from https://php-addition-repository.github.io/main/.
  base: '/main/',
  cleanUrls: true,
  themeConfig: {
    siteTitle: 'PAR',
    nav: [
      { text: 'Get started', link: '/getting-started' },
      {
        text: 'Packages',
        items: [
          { text: 'par/comparison', link: '/comparison/' },
          { text: 'par/types', link: '/types/' },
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
          { text: 'Equality', link: '/comparison/equality' },
          { text: 'Comparing mixed values', link: '/comparison/values' },
        ],
      },
      {
        text: 'par/types',
        items: [
          { text: 'Overview', link: '/types/' },
          { text: 'Why use Optional?', link: '/types/why-optional' },
          { text: 'Optional', link: '/types/optional' },
        ],
      },
    ],
    outline: [2, 3],
    search: { provider: 'local' },
    socialLinks: [{ icon: 'github', link: repository }],
    editLink: { pattern: `${repository}/edit/main/website/:path`, text: 'Edit this page on GitHub' },
    footer: { message: 'Released under the MIT License.' },
  },
})
