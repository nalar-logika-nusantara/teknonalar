<template>
  <div v-if="!edition" class="empty" role="status">
    {{ error || 'Memuat pengaturan…' }}
    <button v-if="error" class="secondary" @click="load">Coba lagi</button>
  </div>
  <form v-else class="edit-edition" @submit.prevent="save">
    <fieldset :disabled="saving" class="edit-columns">
      <section class="portal-panel">
        <h2>Sorotan utama <small>{{ edition.highlights.length }}/5</small></h2>
        <p>Nomor satu tampil pertama di Beranda. Tiga pilihan teratas juga tampil di Berita. Kosongkan untuk memakai urutan otomatis.</p>
        <ol>
          <li v-for="(item, i) in edition.highlights" :key="item.id">
            <b>{{ i + 1 }}</b>
            <RouterLink :to="'/articles/' + item.id" target="_blank">{{ item.title }}</RouterLink>
            <button type="button" class="icon-button up" :aria-label="'Naikkan ' + item.title" :disabled="!i" @click="move(i,-1)"><Icon name="down"/></button>
            <button type="button" class="icon-button" :aria-label="'Turunkan ' + item.title" :disabled="i === edition.highlights.length-1" @click="move(i,1)"><Icon name="down"/></button>
            <button type="button" class="icon-button danger" :aria-label="'Hapus ' + item.title" @click="edition.highlights.splice(i,1)"><Icon name="close"/></button>
          </li>
        </ol>
        <label>Cari artikel terbit
          <input class="field" type="search" placeholder="Ketik judul atau kata kunci" maxlength="120" v-model="query" @keydown.enter.prevent>
        </label>
        <div class="results">
          <p v-if="searchStatus" role="status">{{ searchStatus }}</p>
          <button v-for="item in matches" :key="item.id" type="button" :disabled="edition.highlights.length >= 5 || selected(item)"
                  @click="edition.highlights.push(item)">
            <CoverImage :src="item.image_url" :category="item.category"/>
            <span>{{ item.title }}</span><b>{{ selected(item) ? 'Dipilih' : '+ Pilih' }}</b>
          </button>
        </div>
        <h2>Topik pilihan</h2>
        <p>Maksimal 16 topik, pisahkan dengan koma. Setiap topik membuka pencarian. Kosongkan untuk mengambil topik dari judul artikel.</p>
        <input v-model="topics" aria-label="Topik pilihan" class="field" placeholder="QRIS, GPS, Rust" maxlength="512">
      </section>
      <section class="portal-panel">
        <h2>Penempatan iklan</h2>
        <p>Satu iklan per halaman. Iklan aktif menempati posisi kedua dalam daftar artikel. Saat tidak aktif, artikel mengisi posisinya.</p>
        <div v-for="(name, slot) in slots" :key="slot" class="slot">
          <div class="slot-title">
            <h3>{{ name }}</h3>
            <button type="button" v-if="!adFor(slot)" class="secondary" @click="add(slot)">+ Tambah iklan</button>
            <button type="button" v-else class="danger" @click="edition.ads = edition.ads.filter(a => a.slot !== slot)">Hapus iklan</button>
          </div>
          <div v-for="ad in edition.ads.filter(a => a.slot === slot)" :key="ad.slot" class="ad-form">
            <label><input type="checkbox" v-model="ad.enabled"> Aktifkan sesuai jadwal</label>
            <label>Nama iklan<input class="field" v-model.trim="ad.label" required maxlength="90"></label>
            <label>Tautan tujuan<input class="field" type="url" pattern="https://.+" required placeholder="https://" maxlength="2048" v-model.trim="ad.url"></label>
            <label>Gambar 16:9 (maksimal 5 MB)
              <input type="file" class="field" accept="image/jpeg,image/png,image/webp,image/gif" @change="upload($event,ad)" :disabled="!!uploading">
            </label>
            <p v-if="uploading === slot" role="status">Mengunggah…</p>
            <img v-if="ad.image" :src="ad.image" :alt="ad.label || 'Pratinjau iklan'">
            <p>Jadwal opsional mengikuti zona waktu perangkat ({{ zone }}).</p>
            <div class="dates">
              <label>Mulai<input type="datetime-local" class="field" v-model="ad.start"></label>
              <label>Selesai<input type="datetime-local" class="field" v-model="ad.end" :min="ad.start || undefined"></label>
            </div>
          </div>
        </div>
      </section>
    </fieldset>
    <div class="publish-bar">
      <p v-if="error" role="alert" class="danger">{{ error }}</p>
      <p v-else role="status">{{ notice }}</p>
      <button type="button" class="secondary" @click="reload" :disabled="saving || !!uploading">Muat ulang</button>
      <button class="primary" :disabled="saving || !!uploading">{{ saving ? 'Menyimpan…' : 'Simpan perubahan' }}</button>
    </div>
  </form>
</template>

<script setup>
import { ref, watch } from 'vue'
import axios from 'axios'
import Icon from './Icon.vue'
import CoverImage from './CoverImage.vue'

const slots = { home: 'Beranda', news: 'Berita', category: 'Kategori' }
const zone = Intl.DateTimeFormat().resolvedOptions().timeZone
const edition = ref(null)
const query = ref('')
const matches = ref([])
const searchStatus = ref('')
const topics = ref('')
const saving = ref(false)
const uploading = ref('')
const error = ref('')
const notice = ref('')
const selected = item => edition.value.highlights.some(h => h.id === item.id)
const adFor = slot => edition.value.ads.find(a => a.slot === slot)
const add = slot => edition.value.ads.push({ slot, label:'', image:'', url:'', enabled:false, start:'', end:'' })
function move(i, delta) {
  const list = edition.value.highlights
  list.splice(i + delta, 0, list.splice(i, 1)[0])
}
function localDate(value) {
  if (!value) return ''
  const date = new Date(value)
  return new Date(date.getTime() - date.getTimezoneOffset() * 60000).toISOString().slice(0,16)
}
const utc = value => value ? new Date(value).toISOString() : null
function setEdition(data) {
  topics.value = data.topics.join(', ')
  edition.value = { ...data, ads: data.ads.map(a => ({...a, start:localDate(a.start), end:localDate(a.end)})) }
}
function reload() {
  if (window.confirm('Muat ulang pengaturan dan batalkan perubahan yang belum disimpan?')) load()
}
async function load() {
  error.value = notice.value = ''
  saving.value = true
  try { setEdition((await axios.get('/admin/edition')).data) }
  catch { error.value = 'Pengaturan gagal dimuat. Coba lagi.' }
  finally { saving.value = false }
}
load()
watch([edition, topics], () => { notice.value = '' }, {deep:true, flush:'sync'})
watch(query, (term, previous, cleanup) => {
  const controller = new AbortController()
  const signal = controller.signal
  matches.value = []
  searchStatus.value = 'Mencari…'
  const timer = setTimeout(async () => {
    try {
      const { data } = await axios.get('/articles', { params:{ q:term.trim() }, signal })
      if (signal.aborted) return
      matches.value = data.data
      searchStatus.value = matches.value.length ? '' : 'Tidak ada artikel yang cocok.'
    } catch { if (!signal.aborted) searchStatus.value = 'Pencarian gagal. Coba kata kunci lain.' }
  }, 260)
  cleanup(() => { clearTimeout(timer); controller.abort() })
}, {immediate:true})

function failure(e) {
  const data = e.response?.data
  return Object.values(data?.errors || {}).flat()[0] || data?.message || 'Perubahan gagal disimpan. Coba lagi.'
}
async function upload(event, ad) {
  const file = event.target.files[0]
  if (!file) return
  error.value = ''
  event.target.value = ''
  if (file.size > 5242880) { error.value = 'Ukuran maksimal gambar 5 MB.'; return }
  uploading.value = ad.slot
  const body = new FormData()
  body.append('file', file)
  try { ad.image = (await axios.post('/uploads/images', body)).data.url }
  catch (e) { error.value = failure(e) }
  finally { uploading.value = '' }
}
async function save() {
  if (saving.value || uploading.value) return
  error.value = notice.value = ''
  const tags = topics.value.split(',').map(s => s.trim().replace(/^#+/, '')).filter(Boolean)
  if (tags.length > 16 || tags.some(t => t.length > 28)) {
    error.value = 'Masukkan maksimal 16 topik, masing-masing hingga 28 karakter.'
    return
  }
  for (const ad of edition.value.ads) {
    if (!ad.image) { error.value = 'Unggah gambar untuk iklan ' + slots[ad.slot] + '.'; return }
    if (ad.start && ad.end && ad.start >= ad.end) { error.value = 'Waktu selesai harus sesudah waktu mulai.'; return }
  }
  saving.value = true
  try {
    const { data } = await axios.put('/admin/edition', {
      revision: edition.value.revision,
      highlights: edition.value.highlights.map(a => a.id),
      topics: tags,
      ads: edition.value.ads.map(a => ({...a, start:utc(a.start), end:utc(a.end)}))
    })
    setEdition(data)
    notice.value = 'Perubahan tersimpan.'
  } catch (e) { error.value = failure(e) }
  finally { saving.value = false }
}
</script>

<style scoped>
.edit-columns { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:22px; align-items:start; }
.portal-panel { padding-bottom:22px !important; }
h2 { font-size:1.32rem; margin:22px 0 8px; }
small,b { color:var(--text-link); }
p { font-size:.92rem; color:var(--text-muted); margin-bottom:12px; }
label { display:block; font-size:.92rem; font-weight:600; }
.field { margin-top:5px; font-size:.93rem; }
li,.results button,.slot-title,.publish-bar { display:flex; align-items:center; gap:9px; }
li,.results button { padding:10px 0; font-size:.91rem; border-bottom:1px solid var(--border-color); }
li a,.results span { flex:1; overflow-wrap:anywhere; }
.up { transform:rotate(180deg); }
li button { width:31px; height:35px; }
ol { margin-bottom:20px; }
.results { margin-top:10px; max-height:310px; overflow-y:auto; }
.results button { width:100%; text-align:left; padding:10px 6px; }
.results button:hover { background:var(--bg-hover); }
.results button:focus-visible { outline-offset:-3px; }
.results img { width:62px; height:46px; border-radius:6px; object-fit:cover; }
.slot { border-top:1px solid var(--border-color); padding:16px 0; }
.slot-title { justify-content:space-between; }
.ad-form { display:grid; gap:12px; margin-top:15px; min-width:0; grid-template-columns:minmax(0,1fr); }
.ad-form img { max-height:170px; border-radius:8px; }
.dates { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr)); gap:12px; }
.dates input { min-width:0; padding:10px 6px; }
.publish-bar { position:sticky; bottom:0; padding:14px; margin-top:16px; flex-wrap:wrap; justify-content:flex-end; background:var(--bg-card); border:1px solid var(--border-color); border-radius:12px; box-shadow:var(--shadow); }
.publish-bar p { margin:0 auto 0 0; }
@media(max-width:850px) {
  .edit-columns { grid-template-columns:minmax(0,1fr); }
  .publish-bar { padding:10px 6px; gap:6px; }
  .publish-bar button { padding:10px 9px; font-size:.85rem; }
  li { gap:3px; }
}
</style>
