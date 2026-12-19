<template>
  <div class="edition" :class="{ homepage: home }">
    <nav v-if="home && hotTopics.length" class="hot-topics" aria-label="Topik pilihan">
      <strong><Icon name="trend" :size="18"/>Topik pilihan</strong>
      <RouterLink v-for="topic in hotTopics.slice(0, 5)" :key="topic" :to="{path:'/news', query:{q:topic}}">#{{ topic }}</RouterLink>
      <button v-if="hotTopics.length > 5" class="more-topics" :aria-expanded="expanded" aria-controls="other-topics" @click="expanded = !expanded">
        {{ expanded ? 'Tutup' : '+' + (hotTopics.length - 5) + ' topik' }} <Icon name="down" :size="15"/>
      </button>
      <div v-if="hotTopics.length > 5" v-show="expanded" id="other-topics">
        <RouterLink v-for="topic in hotTopics.slice(5)" :key="topic" :to="{path:'/news', query:{q:topic}}">#{{ topic }}</RouterLink>
      </div>
    </nav>
    <nav v-if="channel" class="crumbs" aria-label="Jejak navigasi">
      <RouterLink to="/">Beranda</RouterLink><Icon name="right" :size="14"/>Kategori<Icon name="right" :size="14"/><b>{{ category }}</b>
    </nav>
    <header v-if="!home" class="page-intro">
      <h1 class="section-title">{{ heading }}</h1>
      <p v-if="channel">{{ descriptions[category] }}</p>
      <p v-if="saved">Koleksi bacaan yang Anda simpan di perangkat ini.</p>
      <p v-else-if="ranking">Artikel yang paling banyak dibaca minggu ini{{ category ? ' dalam kategori ' + category : '' }}.</p>
      <p v-else-if="term && !loading && !error" role="status">{{ total }} artikel ditemukan <RouterLink class="text-link" :to="{ path: '/news', query: { category: category || undefined, sort } }">Hapus pencarian</RouterLink></p>
    </header>

    <div v-if="loading && !stories.length" role="status" aria-label="Memuat artikel" class="skeleton" :style="{height: home ? 'clamp(360px, 32vw, 460px)' : '220px'}"></div>
    <div v-else-if="error" role="alert" class="empty">
      <h2>Artikel belum bisa dimuat</h2>
      <p>Periksa koneksi Anda, lalu coba lagi.</p>
      <button @click="load()" class="secondary">Coba lagi</button>
    </div>
    <template v-else>
      <section v-if="home && hero" class="feature" aria-label="Sorotan utama" aria-roledescription="karusel"
               @keydown.left.prevent="move(-1)" @keydown.right.prevent="move(1)"
               @touchstart.passive="startSwipe" @touchend.passive="swipe" @touchcancel.passive="cancelSwipe">
        <RouterLink :to="'/articles/' + hero.id" class="feature-link">
          <CoverImage :key="hero.id" :src="hero.image_url" :alt="hero.title" :category="hero.category" eager
                      sizes="(max-width: 680px) 100vw, (max-width: 1440px) 57vw, 810px"/>
          <div class="feature-caption" aria-live="polite" aria-atomic="true">
            <span class="feature-topic">Sorotan utama</span>
            <h1 :title="hero.title" :class="{ long: hero.title.length > 64 }">{{ hero.title }}</h1>
            <div class="feature-meta">
              <span>{{ hero.user?.name || 'TeknoNalar' }}</span>
              <time :datetime="hero.created_at">{{ dateLabel(hero.created_at) }}</time>
            </div>
            <span class="primary">Baca artikel <Icon name="right" :size="18"/></span>
          </div>
        </RouterLink>
        <div v-if="slides.length > 1" class="slider">
          <span aria-hidden="true">{{ String(slide + 1).padStart(2, '0') }} / {{ String(slides.length).padStart(2, '0') }}</span>
          <button class="icon-button" @click="move(-1)" aria-label="Sorotan sebelumnya"><Icon name="left" /></button>
          <button class="icon-button" @click="move(1)" aria-label="Sorotan berikutnya"><Icon name="right" /></button>
        </div>
      </section>

      <div :class="{ 'home-columns': home && hero && popular.length && cards.length }">
        <section class="feed" aria-label="Daftar artikel" v-if="!home || cards.length || !hero || page < lastPage">
          <div class="section-bar" v-if="!saved">
            <h2 v-if="home" class="section-title">Artikel Terbaru</h2>
            <RouterLink v-if="home" to="/news" class="all-stories" aria-label="Lihat semua berita">Lihat semua <Icon name="right" :size="16"/></RouterLink>
            <nav class="topic-filter" aria-label="Filter kategori">
              <RouterLink v-for="t in ['', ...topics]" :key="t" :to="{ path: route.path, query: { q: term || undefined, category: t || undefined, sort: t || news ? sort : undefined } }"
                          :aria-current="category === t ? 'page' : 'false'" :class="{ chosen: category === t }">{{ t || 'Semua' }}</RouterLink>
            </nav>
            <label v-if="news || channel" class="sort-order">Urutkan
              <select class="field" :value="sort || 'latest'" @change="changeSort">
                <option value="latest">Terbaru</option><option value="views">Paling dibaca</option>
              </select>
            </label>
          </div>
          <StoryCard v-if="channel && stories.length" class="channel-lead" :story="stories[0]" summary show-read featured/>
          <div v-if="cards.length || ad" class="feed-layout" :class="{ 'with-rail': picks.length }">
            <div :class="[news || ranking ? 'news-list' : 'story-grid', { 'wide-grid': home || channel }]">
              <template v-for="(item, index) in cards" :key="item.id">
                <StoryCard :story="item" :rank="ranking ? index + 1 : undefined" :show-read="!home" :summary="!home && !saved"/>
                <aside v-if="ad && index === 0" class="sponsor" aria-label="Iklan">
                  <span>Iklan</span>
                  <a :href="ad.url" rel="sponsored noopener noreferrer" target="_blank">
                    <img :src="ad.image" :alt="ad.label" @error="adFailed = true">
                    <strong>{{ ad.label }} <Icon name="right" :size="16"/></strong>
                  </a>
                </aside>
              </template>
            </div>
            <aside v-if="picks.length" class="news-rail">
              <h2 class="section-title">{{ highlights.length ? 'Pilihan Redaksi' : 'Terpopuler' }}</h2>
              <StoryCard v-for="item in picks" :key="item.id" :story="item"/>
            </aside>
          </div>
          <div v-else-if="!stories.length || saved || ranking" class="empty">
            <Icon :name="saved ? 'bookmark' : 'search'" :size="32"/>
            <h2>{{ saved ? 'Belum ada artikel tersimpan' : term || category ? 'Tidak ada artikel yang cocok' : 'Belum ada artikel' }}</h2>
            <p>{{ saved ? 'Gunakan ikon penanda di foto artikel untuk menyimpannya di sini.' : term || category ? 'Coba kata kunci atau kategori lain.' : 'Artikel akan muncul setelah diterbitkan.' }}</p>
            <RouterLink v-if="!home" to="/news" class="secondary">Lihat semua berita</RouterLink>
          </div>
          <div class="more" v-if="page < lastPage || startPage > 1">
            <RouterLink v-if="startPage > 1" class="secondary" rel="prev" :to="archivePage(startPage - 1)">Halaman sebelumnya</RouterLink>
            <a v-if="page < lastPage" class="secondary" rel="next" :href="router.resolve(archivePage(page + 1)).href"
               :aria-disabled="loading" @click="loadNext">{{ loading ? 'Memuat…' : 'Muat lebih banyak' }}</a>
            <p v-if="moreError" class="danger" role="alert">{{ moreError }}</p>
          </div>
        </section>
        <aside v-if="home && hero && popular.length" class="popular" aria-label="Terpopuler minggu ini">
          <div class="popular-heading">
            <h2><Icon name="trend" :size="26"/> Terpopuler</h2>
            <RouterLink to="/terpopuler" class="all-stories" aria-label="Lihat semua artikel terpopuler minggu ini">
              Minggu ini <Icon name="right" :size="16"/>
            </RouterLink>
          </div>
          <ol>
            <li v-for="(item, index) in popular.slice(0, 5)" :key="item.id">
              <RouterLink :to="'/articles/' + item.id">
                <span class="rank" aria-hidden="true">{{ String(index + 1).padStart(2, '0') }}</span>
                <div>
                  <h3 :title="item.title">{{ item.title }}</h3>
                  <div class="story-meta"><span class="topic">{{ item.category }}</span><time :datetime="item.created_at">{{ dateLabel(item.created_at) }}</time></div>
                </div>
                <CoverImage :src="item.image_url" :preview="item.preview_url" :category="item.category"
                            sizes="(max-width: 420px) 80px, 100px" width="100" height="80"/>
              </RouterLink>
            </li>
          </ol>
        </aside>
      </div>
    </template>
    <VideoSection v-if="home" compact />
    <Newsletter v-if="!saved"/>
  </div>
</template>

<script setup>
import axios from 'axios'
import { computed, defineAsyncComponent, ref, watch, onBeforeUnmount } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { applySeo } from '../composables/useSEO'
import { bookmarks, dateLabel, topics } from '../editorial'
import StoryCard from './StoryCard.vue'
import CoverImage from './CoverImage.vue'
import Newsletter from './Newsletter.vue'
import Icon from './Icon.vue'
const VideoSection = defineAsyncComponent(() => import('./VideoSection.vue'))

const route = useRoute()
const router = useRouter()
const descriptions = {
  Teknologi: 'Perangkat baru, kecerdasan buatan, dan cara teknologi mengubah keseharian.',
  Pemrograman: 'Tutorial, bahasa pemrograman, dan praktik pengembangan perangkat lunak.',
  'Cyber Security': 'Privasi, keamanan akun, dan cara melindungi data pribadi.',
  'Sistem Digital': 'Dari jaringan hingga komputasi awan, kenali sistem di balik layanan digital.'
}
const term = computed(() => String(route.query.q || '').trim().slice(0, 120))
const category = computed(() => topics.includes(route.query.category) ? route.query.category : '')
const startPage = computed(() => {
  const value = Number(route.query.page)
  return ['/', '/news'].includes(route.path) && Number.isInteger(value) && value > 1 && value <= 1000000 ? value : 1
})
const home = computed(() => route.path === '/' && startPage.value === 1 && !term.value && !category.value)
const saved = computed(() => route.path === '/tersimpan')
const ranking = computed(() => route.path === '/terpopuler')
const channel = computed(() => route.path === '/' && startPage.value === 1 && !!category.value && !term.value)
const news = computed(() => route.path === '/news' || (route.path === '/' && (!!term.value || startPage.value > 1)))
const sort = computed(() => (news.value || channel.value) && route.query.sort === 'views' ? 'views' : undefined)
function changeSort(event) {
  router.push({ path: route.path, query: { ...route.query, page: undefined, sort: event.target.value === 'views' ? 'views' : undefined } })
}
function archivePage(number) {
  return {
    path: number === 1 && category.value && !term.value ? '/' : '/news',
    query: { category: category.value || undefined, q: term.value || undefined, sort: sort.value, page: number > 1 ? number : undefined }
  }
}
function loadNext(event) {
  if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return
  event.preventDefault()
  if (!loading.value) load(true)
}
const edition = ref({})
const adFailed = ref(false)
const highlights = computed(() => edition.value.highlights || [])
const picks = computed(() => news.value && !term.value && !category.value
  ? (highlights.value.length ? highlights.value : popular.value).slice(0, 3) : [])
const ad = computed(() => {
  if (adFailed.value || !cards.value.length || term.value) return null
  const slot = home.value ? 'home' : channel.value ? 'category' : news.value ? 'news' : ''
  return edition.value.ads?.find(item => item.slot === slot)
})
const expanded = ref(false)
const hotTopics = computed(() => {
  if (edition.value.topics?.length) return edition.value.topics
  const keywords = /\b(?:Mars|QRIS|Kabel Laut|Emoji|Panel Surya|USB-C|Privasi Foto|GPS|Bluetooth|Sampah Elektronik|JavaScript|AI|Windows|Android|Apple|Google|Microsoft|OpenAI|Rust|Cloud|Python|WhatsApp|Samsung|Nvidia|Linux|ChatGPT|YouTube|iPhone|Passkey|Meta|GitHub)\b/gi
  const titles = [...stories.value, ...highlights.value, ...popular.value]
  const matches = titles.map(item => item.title.match(keywords) || [])
  // Give each headline a turn before adding secondary keywords.
  const tags = [...matches.map(tags => tags[0]).filter(Boolean), ...matches.flat()]
  return [...new Map(tags.map(tag => [tag.toLowerCase(), tag])).values()].slice(0, 16)
})
const heading = computed(() => saved.value ? 'Artikel Tersimpan' : ranking.value ? 'Terpopuler Minggu Ini' :
  term.value ? 'Hasil pencarian “' + term.value + '”' : category.value || (home.value ? 'Beranda' : 'Berita Terbaru'))

const stories = ref([])
const popular = ref([])
const page = ref(1)
const total = ref(0)
const lastPage = ref(1)
const slide = ref(0)
const loading = ref(true)
const error = ref(false)
const moreError = ref('')
const slides = computed(() => highlights.value.length ? highlights.value : stories.value.slice(0, 5))
const hero = computed(() => slides.value[slide.value])
const cards = computed(() => {
  if (saved.value) return stories.value.filter(item => bookmarks.value.includes(item.id))
  if (channel.value) return stories.value.slice(1)
  if (home.value) return stories.value.filter(item => item.id !== slides.value[0]?.id)
  return stories.value
})
const move = step => { slide.value = (slide.value + step + slides.value.length) % slides.value.length }
let touchStart = null, touchY
function cancelSwipe() { touchStart = null }
function startSwipe(event) {
  touchStart = event.touches.length === 1 ? event.touches[0].clientX : null
  touchY = event.touches[0]?.clientY
}
function swipe(event) {
  if (touchStart == null || event.touches.length) return
  const diff = event.changedTouches[0].clientX - touchStart
  const vertical = event.changedTouches[0].clientY - touchY
  touchStart = null
  if (Math.abs(diff) > Math.max(60, Math.abs(vertical) * 1.5)) move(diff < 0 ? 1 : -1)
}

let request
async function load(append = false) {
  request?.abort()
  request = new AbortController()
  const signal = request.signal
  loading.value = true
  error.value = false
  moreError.value = ''
  if (!append) {
    slide.value = 0
    stories.value = []
    popular.value = []
    page.value = lastPage.value = 1
    edition.value = {}
    adFailed.value = false
    if (home.value || (news.value && !term.value && !category.value)) {
      axios.get('/articles/popular', { signal }).then(({ data }) => {
        if (!signal.aborted && Array.isArray(data)) popular.value = data
      }).catch(() => { /* The main feed remains available. */ })
    }
  }
  try {
    if (saved.value || ranking.value) {
      if (saved.value && !bookmarks.value.length) return
      const { data } = saved.value
        ? await axios.get('/articles/saved', { signal, params: { ids: bookmarks.value.join(',') } })
        : await axios.get('/articles/popular', { signal, params: { category: category.value || undefined } })
      if (!signal.aborted) stories.value = data
      return
    }
    const params = { sort: sort.value, q: term.value || undefined, category: category.value || undefined, page: append ? page.value + 1 : startPage.value }
    const [layout, { data }] = await Promise.all([
      append || term.value ? null : axios.get('/edition', { signal, timeout: 2000 }).catch(() => null),
      axios.get('/articles', { params, signal })
    ])
    if (signal.aborted) return
    if (layout) edition.value = layout.data
    if (!append && !data.data.length && (category.value || startPage.value > 1)) applySeo(null, 'Artikel tidak ditemukan | TeknoNalar')
    stories.value = append ? [...new Map([...stories.value, ...data.data].map(item => [item.id, item])).values()] : data.data
    page.value = data.current_page
    lastPage.value = data.last_page
    total.value = data.total
  } catch {
    if (signal.aborted) return
    if (append) moreError.value = 'Gagal memuat halaman berikutnya. Coba lagi.'
    else error.value = true
  } finally {
    if (!signal.aborted) loading.value = false
  }
}
const initialPath = route.path
watch(() => route.fullPath, () => { if (route.path === initialPath) load() }, { immediate: true })
onBeforeUnmount(() => request?.abort())
</script>
