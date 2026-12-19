import { ref } from 'vue'

export const topics = ['Teknologi', 'Pemrograman', 'Cyber Security', 'Sistem Digital']
export const coverFor = topic => '/editorial/' + ({
  'Teknologi': 'ponsel', 'Pemrograman': 'kode', 'Cyber Security': 'privasi', 'Sistem Digital': 'server'
}[topic] || 'chip-ai') + '.webp'

export function mediaPath(path) {
  if (!path) return ''
  // Media uploaded on another port or under an old APP_URL still lives on this server.
  const local = String(path).replaceAll('\\', '/')
    .replace(/^https?:\/\/(?:127\.0\.0\.1|localhost)(?::\d+)?\/+/i, '/')
    .replace(/^\/?(?:public\/)?storage\/+/i, '/storage/')
    .replace(/^\/?(?:Image\/)?(article_images|articles|uploads|thumbnails|videos)\//i, '/storage/$1/')
  return local
}

const date = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })
export function dateLabel(value, full = false) {
  const stamp = new Date(value)
  if (!Number.isFinite(stamp.valueOf())) return ''
  const minutes = Math.floor((Date.now() - stamp) / 60000)
  if (full || minutes >= 1440) return date.format(stamp)
  if (minutes < 1) return 'Baru saja'
  if (minutes < 60) return minutes + ' menit lalu'
  return Math.floor(minutes / 60) + ' jam lalu'
}

function readList(key) {
  try {
    const ids = JSON.parse(localStorage.getItem(key) || '[]')
    return Array.isArray(ids) ? ids.filter(Number.isSafeInteger) : []
  } catch {
    return []
  }
}
export const bookmarks = ref(readList('tn-saved'))
export const readArticles = ref(readList('read_articles'))
export const bookmarkNotice = ref(null)
function storeBookmarks(ids) {
  bookmarks.value = ids
  try {
    localStorage.setItem('tn-saved', JSON.stringify(ids))
    return true
  } catch { return false }
}
export function toggleSaved(id) {
  const previous = bookmarks.value
  const removed = previous.includes(id)
  const persisted = storeBookmarks(removed ? previous.filter(i => i !== id) : [id, ...previous].slice(0, 100))
  bookmarkNotice.value = { previous, removed, persisted }
}
export function undoBookmark() {
  if (!bookmarkNotice.value) return
  storeBookmarks(bookmarkNotice.value.previous)
  bookmarkNotice.value = null
}
export function markRead(id) {
  readArticles.value = [id, ...readArticles.value.filter(i => i !== id)].slice(0, 300)
  try { localStorage.setItem('read_articles', JSON.stringify(readArticles.value)) } catch { /* Storage may be full. */ }
}
