<template>
  <div class="search-panel" @keydown.esc.stop.prevent="emit('close')" @keydown.down.prevent="step(1)" @keydown.up.prevent="step(-1)">
    <form role="search" class="wrap" @submit.prevent="submit">
      <div class="searchbar">
        <label class="search-field">
          <Icon name="search" />
          <input ref="input" v-model="query" type="search" aria-label="Kata kunci" maxlength="120"
                 autocomplete="off" placeholder="Cari artikel atau topik">
        </label>
        <button class="primary" type="submit">Cari</button>
        <button type="button" class="icon-button" aria-label="Tutup pencarian" @click="emit('close')"><Icon name="close"/></button>
      </div>
      <div ref="options" class="matches">
        <p role="status" class="text-muted">{{ status }}</p>
        <nav v-if="term.length < 2" aria-label="Jelajahi kategori">
          <RouterLink v-for="topic in topics" :key="topic" :to="{path:'/',query:{category:topic}}" @click="emit('navigate')">{{ topic }}</RouterLink>
        </nav>
        <RouterLink v-for="item in items" :key="item.id" class="result" :to="'/articles/' + item.id" @click="emit('navigate')">
          <CoverImage :src="item.image_url" :preview="item.preview_url" :category="item.category" sizes="78px"/>
          <div><span>{{ item.category }}</span><h3>{{ item.title }}</h3></div>
          <Icon name="right" :size="16"/>
        </RouterLink>
        <RouterLink v-if="term.length >= 2 && !busy && (items.length || failed)" :to="destination" class="all" @click="emit('navigate')">
          {{ failed ? 'Buka halaman pencarian' : 'Lihat semua hasil (' + total + ')' }} <Icon name="right" :size="16"/>
        </RouterLink>
      </div>
    </form>
  </div>
</template>
<script setup>
import { computed, ref, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'
import Icon from './Icon.vue'
import CoverImage from './CoverImage.vue'
import { topics } from '../editorial'

const emit = defineEmits(['close','navigate'])
const route = useRoute(), router = useRouter()
const input = ref(null), options = ref(null)
const query = ref(String(route.query.q || '').slice(0,120))
const term = computed(() => query.value.trim())
const destination = computed(() => ({ path: '/news', query: { q: term.value || undefined } }))
const items = ref([]), total = ref(0), busy = ref(false), failed = ref(false)
const status = computed(() => {
  if (term.value.length < 2) return 'Jelajahi kategori'
  if (busy.value) return 'Mencari artikel…'
  if (failed.value) return 'Pratinjau pencarian tidak tersedia.'
  return items.value.length ? 'Hasil pencarian' : 'Tidak ada artikel yang cocok. Coba kata kunci lain.'
})
onMounted(() => input.value.focus())
function submit() {
  router.push(destination.value)
  emit('navigate')
}
function step(delta) {
  const targets = [input.value, ...options.value.querySelectorAll('a')]
  const index = targets.indexOf(document.activeElement)
  targets[(Math.max(0,index) + delta + targets.length) % targets.length].focus()
}
watch(term, (q, _, cleanup) => {
  items.value = []
  failed.value = false
  busy.value = q.length >= 2
  if (!busy.value) return
  const controller = new AbortController()
  const { signal } = controller
  const timer = setTimeout(async () => {
    try {
      const { data } = await axios.get('/articles', { params: { q }, signal, timeout: 6000 })
      if (signal.aborted) return
      items.value = data.data.slice(0, 4)
      total.value = data.total
    } catch {
      if (!signal.aborted) failed.value = true
    } finally {
      if (!signal.aborted) busy.value = false
    }
  }, 280)
  cleanup(() => { clearTimeout(timer); controller.abort() })
}, { immediate: true })
</script>
<style scoped>
.search-panel { position: absolute; inset: 100% 0 auto; background: var(--bg-card); border-block: 1px solid var(--border-color); box-shadow: 0 15px 26px #0319421a; max-height: calc(100dvh - var(--bar)); overflow-y: auto; overscroll-behavior: contain; }
form { max-width: 800px; padding-block: 18px 22px; }
.searchbar { gap: 10px; }
.search-field { position: relative; flex: 1; min-width: 0; }
.search-field svg { position: absolute; top: 50%; left: 14px; transform: translateY(-50%); color: var(--text-muted); }
.search-field input { width: 100%; padding: 10px 12px 10px 44px; border-radius: 10px; background: var(--bg-input); border: 1px solid var(--border-strong); font-size: 1rem; }
.search-field input:focus { outline: none; border-color: var(--accent); box-shadow: 0 0 0 3px #2762f52b; }
.matches p { margin: 16px 0 5px; font-size: .88rem; font-weight: 600; }
nav, .result, .all { display: flex; align-items: center; gap: 14px; }
nav { flex-wrap: wrap; gap: 8px; padding-top: 6px; }
nav a { padding: 8px 12px; background: var(--bg-elevated); border-radius: 8px; font-size: .88rem; font-weight: 600; }
.result { padding: 10px 4px; border-bottom: 1px solid var(--border-color); }
.result img { width: 78px; height: 54px; object-fit: cover; border-radius: 7px; }
.result div { flex: 1; }
.result span { color: var(--text-link); font-size: .78rem; font-weight: 620; }
.result h3 { margin-top: 3px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.matches a:hover,.matches a:focus-visible { color: var(--text-link); background: var(--bg-hover); }
.all { color: var(--text-link); font-weight: 650; justify-content: center; padding: 12px 0 4px; }
@media(max-width: 540px) {
  .searchbar { gap: 6px; }
  .searchbar .primary { padding-inline: 13px; }
  .search-field svg { display: none; }
  .search-field input { padding-inline: 10px; }
  .result { gap: 10px; font-size: .93rem; }
  .result img { width: 64px; }
}
</style>
