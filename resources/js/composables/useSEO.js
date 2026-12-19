import { topics } from '../editorial'

// On a direct visit Laravel owns the head. Reuse its metadata for client navigation.
const sections = JSON.parse(document.getElementById('site-pages')?.textContent || '{}')

export function applySeo(page, fallback = 'TeknoNalar') {
  document.head.querySelectorAll([
    'link[rel="canonical"]', '#page-schema', 'meta[name="description"]', 'meta[name="author"]',
    'meta[property^="og:"]', 'meta[property^="article:"]', 'meta[name^="twitter:"]'
  ].join(',')).forEach(node => node.remove())

  function meta(name, content) {
    if (!content) return
    const tag = document.createElement('meta')
    tag.setAttribute(/^(og|article):/.test(name) ? 'property' : 'name', name)
    tag.content = content
    document.head.append(tag)
  }

  document.title = page ? page.title + ' | TeknoNalar' : fallback
  document.querySelector('meta[name="robots"]')?.setAttribute('content',
    page ? 'index, follow, max-image-preview:large' : 'noindex, follow')
  if (!page) return

  const { canonical, title, description, schema } = page
  const image = page.image || new URL('/editorial/chip-ai.webp', canonical).href
  const link = document.createElement('link')
  link.rel = 'canonical'
  link.href = canonical
  document.head.append(link)
  const article = schema?.['@graph']?.find(item => item['@type'] === 'Article')
  meta('description', description)
  meta('og:locale', 'id_ID')
  meta('og:site_name', 'TeknoNalar')
  meta('og:type', article ? 'article' : 'website')
  meta('og:url', canonical)
  meta('og:image:alt', title)
  meta('twitter:card', 'summary_large_image')
  for (const prefix of ['og', 'twitter']) {
    meta(prefix + ':title', title)
    meta(prefix + ':description', description)
    meta(prefix + ':image', image)
  }
  if (article) {
    meta('author', article.author.name)
    meta('article:section', article.articleSection)
    meta('article:published_time', article.datePublished)
    meta('article:modified_time', article.dateModified)
  }
  if (schema) {
    const node = document.createElement('script')
    node.id = 'page-schema'
    node.type = 'application/ld+json'
    node.textContent = JSON.stringify(schema)
    document.head.append(node)
  }
}

export function navigateSeo(to, fallback) {
  const { category, q, sort, page } = to.query
  if (to.path === '/about') return applySeo(sections['/about'])
  if (!['/', '/news'].includes(to.path) || q || (sort && sort !== 'latest') || (category && !topics.includes(category))) {
    return applySeo(null, q ? 'Hasil pencarian | TeknoNalar' : fallback)
  }
  const number = Number(page || 1)
  if (!Number.isInteger(number) || number < 1 || number > 1000000) return applySeo(null, fallback)
  const entry = sections[category || (number > 1 ? '/news' : to.path)]
  if (!entry || number === 1) return applySeo(entry, fallback)
  const url = new URL(sections['/news'].canonical)
  if (category) url.searchParams.set('category', category)
  url.searchParams.set('page', number)
  applySeo({ ...entry, canonical: url.href, title: entry.title + ' | Halaman ' + number })
}

export function initialArticle(id) {
  const node = document.getElementById('initial-article')
  if (!node) return null
  node.remove()
  const story = JSON.parse(node.textContent)
  return String(story.id) === String(id) ? story : null
}
