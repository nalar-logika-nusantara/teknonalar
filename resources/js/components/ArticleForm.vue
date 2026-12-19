<template>
  <section>
    <header class="page-intro">
      <h1>{{ id ? 'Edit Artikel' : 'Tulis Artikel' }}</h1>
      <p>{{ authState.isAdmin ? 'Kelola naskah dan sampul artikel.' : 'Redaksi akan memeriksa naskah sebelum menerbitkannya.' }}</p>
    </header>
    <div v-if="loading" class="skeleton h-80" role="status" aria-label="Memuat naskah"></div>
    <div v-else-if="failed" class="empty" role="alert">
      <h2>{{ failed }}</h2><RouterLink to="/my-articles" class="secondary mt-4">Artikel saya</RouterLink>
    </div>
    <form v-else class="writer" @submit.prevent="submit">
      <div class="panel space-y-6">
        <div v-if="previous" class="draft">
          <span>Ada draf di perangkat ini.</span>
          <button type="button" @click="restore" class="text-link font-semibold">Pulihkan draf</button>
        </div>
        <label>Judul artikel
          <input v-model="title" class="field title-field" placeholder="Tulis judul yang jelas dan spesifik" maxlength="255" required>
        </label>
        <label>Isi artikel
          <textarea v-model="content" class="field" rows="15" required minlength="50" placeholder="Mulai menulis di sini. Pisahkan paragraf dengan satu baris kosong."></textarea>
        </label>
        <div class="flex flex-wrap justify-between gap-3 text-muted text-sm">
          <span>{{ count }} kata · {{ content.trim().length }} karakter (min. 50)</span>
          <span v-if="draftNote">{{ draftNote }}</span>
        </div>
        <button type="button" class="text-link font-semibold text-sm" @click="backup">Unduh cadangan naskah</button>
      </div>
      <aside class="panel space-y-5">
        <label>Kategori
          <select class="field" v-model="category" required>
            <option v-for="topic in topics" :key="topic">{{ topic }}</option>
          </select>
        </label>
        <fieldset>
          <legend>Sampul artikel</legend>
          <div class="method">
            <button type="button" :aria-pressed="mode === 'file'" @click="method('file')">Unggah berkas</button>
            <button type="button" :aria-pressed="mode === 'url'" @click="method('url')">Tautan gambar</button>
          </div>
          <input ref="picker" hidden type="file" aria-label="Pilih gambar" accept="image/png,image/jpeg,image/webp,image/gif" @change="choose($event.target.files[0])">
          <button v-if="mode === 'file'" type="button" class="drop" @dragover.prevent @drop.prevent="choose($event.dataTransfer.files[0])" @click="picker.click()">
            <Icon name="image" :size="28"/>{{ file?.name || 'Pilih atau seret gambar ke sini' }}
          </button>
          <label v-else>URL gambar
            <input v-model.trim="url" class="field" type="url" maxlength="255" placeholder="https://..." @input="imageError = ''"/>
          </label>
          <p class="text-sm text-muted mt-2">{{ mode === 'file' ? 'JPG, PNG, WebP, atau GIF hingga 5 MB.' : 'Gunakan tautan HTTPS langsung ke gambar.' }}</p>
          <div v-if="source" class="mt-4">
            <img :key="source" :src="source" alt="Pratinjau sampul" class="rounded-xl w-full aspect-video object-cover bg-elevated"
                 @load="onLoad" @error="onError">
            <div class="flex items-center justify-between mt-2 text-sm">
              <button v-if="ready && mode === 'file'" type="button" class="text-link font-semibold" @click="editing = true">Edit gambar</button>
              <button v-if="file || url" type="button" class="danger" @click="clear">{{ original ? 'Gunakan sampul lama' : 'Hapus gambar' }}</button>
            </div>
          </div>
          <p v-if="imageError" class="danger mt-3 text-sm" role="alert">{{ imageError }}</p>
        </fieldset>
        <section class="search-preview" aria-label="Pratinjau hasil pencarian">
          <h2>Pratinjau pencarian</h2>
          <p class="preview-title">{{ title.trim() || 'Judul artikel' }} | TeknoNalar</p>
          <p>{{ snippet || 'Ringkasan akan diambil dari paragraf pembuka.' }}</p>
          <small>Gunakan judul yang spesifik dan jawab pertanyaan pembaca di awal. Mesin pencari dapat memilih kutipan lain.</small>
        </section>
        <p v-if="error" class="danger text-sm" role="alert">{{ error }}</p>
        <button class="primary w-full" :disabled="busy">{{ busy ? 'Menyimpan…' : id ? 'Simpan perubahan' : authState.isAdmin ? 'Terbitkan artikel' : 'Kirim untuk ditinjau' }}</button>
        <RouterLink class="secondary w-full" to="/my-articles">Kembali ke artikel saya</RouterLink>
      </aside>
    </form>
    <ImageEditor v-if="editing" :source="source" @close="editing = false" @save="choose"/>
    <DialogPanel v-if="result" :title="result.status === 'published' ? 'Artikel terbit' : 'Naskah tersimpan'" @close="finish">
      <p>{{ result.status === 'pending' ? 'Artikel Anda menunggu peninjauan redaksi.' : 'Perubahan Anda sudah disimpan.' }}</p>
      <button class="primary mt-5" @click="finish">{{ result.status === 'published' ? 'Baca artikel' : 'Selesai' }}</button>
    </DialogPanel>
  </section>
</template>
<script setup>
import { computed, ref, watch, onBeforeUnmount, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import axios from 'axios'
import { authState } from '../authState'
import { mediaPath, topics } from '../editorial'
import DialogPanel from './DialogPanel.vue'
import Icon from './Icon.vue'
import ImageEditor from './ImageEditor.vue'
const props = defineProps({ id: String })
const router = useRouter()
const title = ref(''), content = ref(''), category = ref(topics[0])
const mode = ref('file'), original = ref(''), url = ref(''), file = ref(null), blob = ref('')
const picker = ref(null), editing = ref(false), imageError = ref(''), ready = ref(false)
const busy = ref(false), error = ref(''), failed = ref(''), loading = ref(!!props.id), result = ref(null)
const count = computed(() => content.value.trim().split(/\s+/).filter(Boolean).length)
const snippet = computed(() => {
  const text = content.value.replace(/^(?:##\s+|~~~$|Sumber: .*?$)/gmi, '').trim().replace(/\s+/g, ' ')
  const first = text.match(/^(.{90,156}[.!?])\s/u)
  if (first) return first[1]
  const chars = Array.from(text)
  return chars.length <= 157 ? text : chars.slice(0, 157).join('').replace(/\s+\S*$/, '') + '…'
})
const source = computed(() => blob.value || (url.value ? (/^https:\/\//i.test(url.value) ? url.value : '') : mediaPath(original.value)))
watch(source, () => { ready.value = false }, { flush: 'sync' })
function onError() {
  ready.value = false
  imageError.value = 'Gambar tidak dapat dibuka. Pilih berkas lain atau periksa tautannya.'
}
function onLoad() {
  ready.value = true
  imageError.value = ''
}
function clear() {
  if (blob.value) URL.revokeObjectURL(blob.value)
  blob.value = url.value = imageError.value = ''
  file.value = null
  if (picker.value) picker.value.value = ''
}
function method(next) {
  if (next === mode.value) return
  clear()
  mode.value = next
}
function choose(next) {
  if (!next) return
  if (!['image/jpeg','image/png','image/webp','image/gif'].includes(next.type) || next.size > 5242880 || !next.size) {
    imageError.value = 'Pilih gambar JPG, PNG, WebP, atau GIF yang valid hingga 5 MB.'
    picker.value.value = ''
    return
  }
  clear()
  file.value = next
  blob.value = URL.createObjectURL(next)
  editing.value = false
}
const draftKey = 'article_draft:' + authState.user?.id
const previous = ref(null), draftNote = ref('')
let timer
function snapshot() {
  return { title: title.value, category: category.value, content: content.value, image_url: url.value || original.value, needsFile: !!file.value }
}
function backup() {
  const href = URL.createObjectURL(new Blob([JSON.stringify(snapshot(), null, 2)], {type:'application/json'}))
  const a = document.createElement('a')
  a.href = href
  a.download = 'naskah-teknonalar.json'
  a.click()
  setTimeout(() => URL.revokeObjectURL(href), 1000)
}
function saveDraft() {
  if (props.id || result.value || !(title.value || content.value)) return
  try {
    localStorage.setItem(draftKey, JSON.stringify(snapshot()))
    draftNote.value = file.value ? 'Draf teks tersimpan. Pilih ulang berkas saat memulihkan.' : 'Draf tersimpan di perangkat ini.'
  } catch { draftNote.value = 'Draf gagal disimpan di perangkat.' }
}
watch([title, content, category, url, file], () => {
  if (props.id) return
  clearTimeout(timer)
  timer = setTimeout(saveDraft, 700)
})
function restore() {
  const data = previous.value
  if (!data) return
  clear()
  title.value = data.title || ''
  content.value = data.content || ''
  category.value = topics.includes(data.category) ? data.category : topics[0]
  if (data.image_url?.startsWith('https://')) { mode.value = 'url'; url.value = data.image_url }
  else if (data.needsFile) imageError.value = 'Pilih ulang berkas sampul untuk draf ini.'
  previous.value = null
}
onMounted(async () => {
  if (!props.id) {
    try { previous.value = JSON.parse(localStorage.getItem(draftKey)) } catch { draftNote.value = 'Draf lama tidak dapat dibaca.' }
    window.addEventListener('pagehide', saveDraft)
    return
  }
  try {
    const { data } = await axios.get('/articles/' + props.id)
    if (!authState.isAdmin && data.user_id !== authState.user?.id) { failed.value = 'Anda tidak dapat mengedit artikel ini.'; return }
    title.value = data.title
    content.value = data.content
    category.value = data.category
    original.value = data.image_url
  } catch { failed.value = 'Naskah tidak dapat dimuat.' }
  finally { loading.value = false }
})
onBeforeUnmount(() => {
  window.removeEventListener('pagehide', saveDraft)
  clearTimeout(timer)
  saveDraft()
  if (blob.value) URL.revokeObjectURL(blob.value)
})
async function submit() {
  if (busy.value) return
  error.value = ''
  if (!title.value.trim() || content.value.trim().length < 50) { error.value = 'Isi judul dan tulis minimal 50 karakter.'; return }
  if (!source.value || (!ready.value && (file.value || url.value))) {
    imageError.value = 'Pastikan pratinjau sampul sudah tampil sebelum menyimpan.'
    return
  }
  if (imageError.value && (file.value || url.value)) return
  busy.value = true
  const payload = new FormData()
  payload.set('title', title.value.trim())
  payload.set('category', category.value)
  payload.set('content', content.value.trim())
  if (file.value) payload.set('image_file', file.value)
  else if (url.value) payload.set('image_url', url.value)
  if (props.id) payload.set('_method', 'PUT')
  try {
    const { data } = await axios.post(props.id ? '/articles/' + props.id : '/articles', payload)
    result.value = data.article
    clearTimeout(timer)
    if (!props.id) {
      try { localStorage.removeItem(draftKey) } catch { /* The article has already been saved. */ }
    }
  } catch (e) {
    const data = e.response?.data
    error.value = data?.errors ? Object.values(data.errors).flat().join(' ') : e.response?.status === 413 ? 'Berkas melebihi batas unggahan server.' : 'Artikel gagal disimpan. Coba lagi.'
  } finally { busy.value = false }
}
function finish() {
  router.replace(result.value.status === 'published' ? '/articles/' + result.value.id : authState.isAdmin ? '/admin/pending-articles' : '/my-articles')
}
</script>
<style scoped>
.writer { display: grid; grid-template-columns: minmax(0, 1.85fr) minmax(320px, 1fr); align-items: start; gap: 24px; }
.writer label,.writer legend { display: block; font-size: .95rem; font-weight: 650; }
.writer .field { margin-top: 8px; }
.writer .title-field { font-size: 1.25rem; font-weight: 650; }
.writer textarea { line-height: 1.75; resize: vertical; }
.search-preview { padding: 14px; border: 1px solid var(--border-color); border-radius: 12px; font-size: .9rem; line-height: 1.5; overflow-wrap: anywhere; }
.search-preview h2 { font-weight: 650; }
.search-preview .preview-title { color: var(--text-link); font-size: 1.1rem; margin: .5em 0 .25em; }
.search-preview small { display: block; margin-top: 10px; color: var(--text-muted); font-size: .82rem; }
.draft,.method,.drop { display: flex; align-items: center; justify-content: center; gap: 10px; background: var(--bg-elevated); border-radius: 10px; font-size: .9rem; }
.draft { padding: 12px; flex-wrap: wrap; }
.method { margin-block: 10px 14px; padding: 4px; gap: 2px; }
.method button { flex: 1; padding: 8px 4px; font-size: .86rem; border-radius: 8px; }
.method [aria-pressed=true] { background: var(--bg-card); color: var(--text-link); font-weight: 650; box-shadow: 0 1px 4px #142f5b22; }
.drop { width: 100%; padding: 24px 12px; flex-direction: column; color: var(--text-link); font-weight: 600; border: 1px dashed var(--border-strong); overflow-wrap: anywhere; }
.drop:hover { border-color: var(--accent); }
@media(max-width:820px){.writer {grid-template-columns:minmax(0,1fr);} .writer textarea {height:300px;}}
</style>
