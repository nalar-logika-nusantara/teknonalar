<template>
  <div v-if="loading" class="skeleton h-96" role="status" aria-label="Memuat artikel"></div>
  <section v-else-if="error" class="empty" role="alert"><h1>{{ error }}</h1><p>Anda dapat mencoba lagi atau membaca artikel lain.</p><RouterLink class="secondary" to="/news">Lihat berita</RouterLink></section>
  <div v-else-if="article">
    <div class="reading-progress" aria-hidden="true"><div :style="{ transform: 'scaleX(' + progress + ')' }"></div></div>
    <article class="reader" ref="reader">
      <nav class="crumb" aria-label="Jejak halaman">
        <RouterLink to="/">Beranda</RouterLink><Icon name="right" :size="14"/>
        <RouterLink :to="{path:'/',query:{category:article.category}}">{{ article.category }}</RouterLink>
      </nav>
      <header>
        <p v-if="article.status !== 'published'" class="text-link font-semibold mb-3">Pratinjau penulis</p>
        <h1>{{ article.title }}</h1>
        <div class="byline">
          <span class="initial">{{ article.user?.name?.[0]?.toUpperCase() }}</span>
          <div class="flex-1 min-w-0"><p class="font-semibold">{{ article.user?.name }}</p>
            <p class="text-sm text-muted">{{ dateLabel(article.created_at, true) }} · {{ minutes }} menit baca · {{ article.views_count }} kali dibaca</p>
          </div>
        </div>
        <div class="reading-tools">
          <div class="font-options" role="group" aria-label="Ukuran teks artikel">
            <button v-for="(label, index) in ['Kecil', 'Sedang', 'Besar']" :key="label" :aria-label="'Ukuran teks ' + label.toLowerCase()"
                    :title="label" :aria-pressed="scale === index" @click="setScale(index)">A</button>
          </div>
          <template v-if="article.status === 'published'">
            <SaveButton :article="article"/>
            <button class="icon-button" aria-label="Salin tautan" title="Salin tautan" @click="copy"><Icon name="copy" :size="18"/></button>
          </template>
        </div>
        <p v-if="copied" role="status" class="text-link text-sm">{{ copied }}</p>
        <div v-if="canManage" class="flex gap-4 items-center text-sm my-3">
          <RouterLink class="text-link font-semibold" :to="'/articles/' + article.id + '/edit'">Edit artikel</RouterLink>
          <button class="danger" @click="deleting = true">Hapus artikel</button>
        </div>
      </header>
      <CoverImage class="reader-cover" :src="article.image_url" :category="article.category" :alt="article.title" eager sizes="(max-width:900px) 95vw, 860px"/>
      <div ref="prose" class="prose-body" :class="['small', 'medium', 'large'][scale]">
        <template v-for="(paragraph,i) in reading.blocks" :key="i">
          <h2 v-if="paragraph.startsWith('## ')">{{ paragraph.slice(3) }}</h2>
          <pre v-else-if="paragraph.startsWith('~~~') && paragraph.endsWith('~~~')"><code>{{ paragraph.slice(3,-3).trim() }}</code></pre>
          <p v-else>{{ paragraph }}</p>
        </template>
        <section v-if="reading.sources.length" class="references" aria-label="Sumber artikel">
          <h2>Sumber</h2>
          <a v-for="(source,i) in reading.sources" :key="i" :href="source.href" target="_blank" rel="noopener noreferrer nofollow">
            {{ source.label }} <small>{{ source.host }} ↗</small>
          </a>
        </section>
      </div>
      <div class="share" v-if="article.status === 'published'">
        <strong>Bagikan</strong>
        <a v-for="(url,name) in share" :key="name" :href="url" target="_blank" rel="noopener noreferrer">{{ name }}</a>
        <button @click="copy">Salin tautan</button>
        <span class="text-muted">{{ copied }}</span>
      </div>
      <CommentSection v-if="article.status === 'published'" :key="article.id" :article-id="article.id"/>
    </article>
    <section class="mt-12" v-if="related.length">
      <h2 class="section-title mb-6">Artikel Terkait</h2>
      <div class="story-grid"><StoryCard v-for="story in related" :key="story.id" :story="story"/></div>
    </section>
    <DialogPanel v-if="deleting" title="Hapus artikel?" :busy="busy" @close="deleting = false">
      <p>Artikel ini akan dihapus dari daftar bacaan.</p>
      <p v-if="deleteError" class="danger" role="alert">{{ deleteError }}</p>
      <div class="flex justify-end gap-3 mt-6"><button class="secondary" :disabled="busy" @click="deleting = false">Batal</button><button class="primary" :disabled="busy" @click="destroy">Hapus</button></div>
    </DialogPanel>
  </div>
</template>
<script setup>
import axios from 'axios'
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue'
import { useRouter } from 'vue-router'
import { authState } from '../authState'
import { dateLabel, markRead } from '../editorial'
import { applySeo, initialArticle } from '../composables/useSEO'
import CommentSection from './CommentSection.vue'
import DialogPanel from './DialogPanel.vue'
import Icon from './Icon.vue'
import SaveButton from './SaveButton.vue'
import CoverImage from './CoverImage.vue'
import StoryCard from './StoryCard.vue'
const props = defineProps({ id: String })
const router = useRouter()
const reader = ref(null), prose = ref(null), progress = ref(0)
const scale = ref(1)
try {
  const stored = localStorage.getItem('tn-reader-scale')
  if (['0','1','2'].includes(stored)) scale.value = Number(stored)
} catch { /* Use the default text size. */ }
function setScale(index) {
  scale.value = index
  try { localStorage.setItem('tn-reader-scale', String(index)) } catch { /* Session only. */ }
}
watch(prose, (body, _, cleanup) => {
  if (!body) return
  const update = () => {
    const top = reader.value.getBoundingClientRect().top
    const end = body.getBoundingClientRect().bottom
    const distance = end - top - window.innerHeight
    progress.value = distance <= 0 ? 1 : Math.min(1, Math.max(0, -top / distance))
  }
  const observer = typeof ResizeObserver === 'function' ? new ResizeObserver(update) : null
  observer?.observe(reader.value)
  window.addEventListener('scroll', update, { passive: true })
  window.addEventListener('resize', update)
  update()
  cleanup(() => {
    observer?.disconnect()
    window.removeEventListener('scroll', update)
    window.removeEventListener('resize', update)
  })
}, { flush: 'post' })
const article = ref(initialArticle(props.id))
const loading = ref(!article.value), related = ref([])
const copied = ref(''), error = ref(''), deleting = ref(false), busy = ref(false), deleteError = ref('')
const canManage = computed(() => authState.isAdmin || authState.user?.id === article.value?.user_id)
const reading = computed(() => {
  const blocks = [], sources = []
  for (const paragraph of article.value.content.trim().split(/\n\s*\n/)) {
    const match = paragraph.match(/^Sumber: (.+?) - (https:\/\/\S+)$/i)
    if (match) {
      try {
        const url = new URL(match[2])
        sources.push({ label: match[1], href: url.href, host: url.hostname })
        continue
      } catch { /* Keep malformed references as plain text. */ }
    }
    blocks.push(paragraph)
  }
  return { blocks, sources }
})
const minutes = computed(() => Math.ceil(reading.value.blocks.join(' ').split(/\s+/).length / 200))
const title = computed(() => article.value?.title || 'Artikel')
const permalink = computed(() => article.value?.seo?.canonical || document.querySelector('link[rel="canonical"]')?.href || location.origin + location.pathname)
const share = computed(() => {
  const link = encodeURIComponent(permalink.value)
  return {
    WhatsApp: 'https://wa.me/?text=' + encodeURIComponent(title.value) + '%20' + link,
    Facebook: 'https://www.facebook.com/sharer/sharer.php?u=' + link,
    X: 'https://twitter.com/intent/tweet?url=' + link + '&text=' + encodeURIComponent(title.value)
  }
})
async function copy() {
  try { await navigator.clipboard.writeText(permalink.value); copied.value = 'Tautan disalin.' }
  catch { copied.value = 'Salin dari bilah alamat peramban.' }
}
async function destroy() {
  busy.value = true
  try {
    await axios.delete('/articles/' + props.id)
    router.replace('/')
  } catch { deleteError.value = 'Artikel gagal dihapus.' }
  finally { busy.value = false }
}
const controller = new AbortController()
onBeforeUnmount(() => controller.abort())
onMounted(async () => {
  const signal = controller.signal
  try {
    const { data } = await axios.get('/articles/' + props.id, {signal})
    if (signal.aborted) return
    article.value = data
    applySeo(data.status === 'published' ? data.seo : null, data.title + ' | TeknoNalar')
    if (data.status === 'published') markRead(data.id) // Reading history is local.
  } catch (e) {
    if (signal.aborted || (article.value && ![403, 404].includes(e.response?.status))) return
    error.value = ({403:'Artikel belum tersedia untuk umum',404:'Artikel tidak ditemukan'})[e.response?.status] || 'Artikel gagal dimuat'
    applySeo(null, error.value + ' | TeknoNalar')
    return
  } finally { loading.value = false }
  try {
    const { data } = await axios.get('/articles', { signal, params: { category: article.value.category } })
    related.value = data.data.filter(a => a.id !== article.value.id).slice(0,3)
  } catch { /* A failed recommendation request should not interrupt reading. */ }
})
</script>
<style scoped>
.reader { max-width: 860px; margin: 0 auto; }
.crumb,.byline,.share { display: flex; align-items: center; gap: 12px; }
.crumb { color: var(--text-muted); font-size: .94rem; margin-bottom: 26px; }
.crumb a:last-child,.share a,.share button { color: var(--text-link); font-weight: 600; }
.reader h1 { font-size: clamp(1.95rem,4.5vw,3.3rem); line-height: 1.13; letter-spacing: -.04em; text-wrap: balance; }
.byline { margin: 22px 0 18px; }
.reading-progress { position: fixed; left: 0; top: calc(var(--bar) + 1px); width: 100%; height: 3px; z-index: 32; pointer-events: none; }
.reading-progress div { height: 100%; background: var(--accent); transform-origin: left; }
.reading-tools, .font-options { display: flex; align-items: center; gap: 6px; }
.reading-tools { padding: 12px 0; border-top: 1px solid var(--border-color); }
.font-options { background: var(--bg-card); border: 1px solid var(--border-color); padding: 3px; border-radius: 10px; margin-right: auto; gap: 3px; }
.font-options button { width: 38px; height: 32px; border-radius: 7px; font-weight: 650; color: var(--text-secondary); }
.font-options button:first-child { font-size: .82rem; }
.font-options button:last-child { font-size: 1.24rem; }
.font-options button:hover { background: var(--bg-hover); }
.font-options button[aria-pressed="true"] { color: #fff; background: var(--color-primary); }
.reading-tools .icon-button { border: 1px solid var(--border-color); background: var(--bg-card); }
.reading-tools .icon-button:hover, .reading-tools .selected { background: var(--bg-hover); border-color: var(--accent); }
.prose-body.small { font-size: 1rem; max-width: 630px; }
.prose-body.large { font-size: clamp(1.28rem,2.5vw,1.46rem); max-width: 760px; line-height: 1.74; }
.reader-cover { width: 100%; max-height: 70vh; object-fit: contain; border-radius: 16px; background: var(--bg-elevated); }
.prose-body { max-width: 700px; margin: 32px auto; font-size: clamp(1.08rem,2vw,1.2rem); line-height: 1.83; color: var(--text-secondary); }
.prose-body p { white-space: pre-line; margin-top: 1.25em; overflow-wrap: anywhere; }
.prose-body h2 { margin-top: 1.6em; font-size: 1.24em; line-height: 1.35; color: var(--text-primary); }
.prose-body h2 + p { margin-top: .6em; }
.prose-body pre { overflow-x: auto; padding: 16px; background: var(--bg-elevated); border: 1px solid var(--border-color); border-radius: 12px; margin-top: 1.2em; font-size: .85em; }
.references { font-size: .86em; line-height: 1.5; }
.references a { display: block; color: var(--text-link); padding: .45em 0; overflow-wrap: anywhere; }
.references a:hover { text-decoration: underline; }
.references small { color: var(--text-muted); white-space: nowrap; }
.share { border-top: 1px solid var(--border-color); padding-top: 22px; flex-wrap: wrap; gap: 14px; font-size: .94rem; }
@media(max-width:520px){ .byline { gap: 9px; margin: 18px 0 14px; } .byline .initial { width: 34px; height: 34px; } .byline .text-sm {font-size:.8rem;} }
</style>
