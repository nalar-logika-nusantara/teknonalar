<template>
  <section v-if="!compact || videos.length" :class="{ 'mt-12': compact }">
    <div class="section-bar">
      <component :is="compact ? 'h2' : 'h1'" class="section-title">Video</component>
      <RouterLink v-if="compact" class="text-link" to="/video">Semua video</RouterLink>
      <button v-else-if="authState.isAdmin" class="primary" @click="upload = true">Unggah video</button>
    </div>
    <div v-if="loading" class="skeleton h-48"></div>
    <div v-else-if="failed" class="empty" role="alert"><p>Video gagal dimuat.</p><button class="secondary" @click="load">Coba lagi</button></div>
    <div v-else-if="!videos.length" class="empty"><Icon name="play" :size="34"/><h2>Belum ada video</h2><p>Video terbaru akan tampil di sini setelah diunggah.</p><RouterLink class="secondary" to="/news">Baca berita</RouterLink></div>
    <div v-else class="story-grid">
      <article v-for="video in compact ? videos.slice(0,3) : videos" :key="video.id" class="story">
        <button class="text-left w-full" @click="play(video)">
          <div class="story-cover relative">
            <CoverImage :src="video.thumbnail_path" category="Sistem Digital"/>
            <span class="absolute inset-0 grid place-items-center bg-black/20 text-white"><Icon name="play" :size="36" filled/></span>
          </div>
          <h3>{{ video.title }}</h3>
          <p class="text-sm">{{ video.views }} tayangan · {{ dateLabel(video.created_at) }}</p>
        </button>
        <button v-if="authState.isAdmin && !compact" @click="remove = video" class="danger mt-2 text-sm">Hapus video</button>
      </article>
    </div>
    <DialogPanel v-if="playing" :title="playing.title" @close="playing = null">
      <video class="w-full rounded-lg" :src="mediaPath(playing.file_path)" controls autoplay playsinline @playing.once="view" @error="error = 'Video tidak dapat diputar oleh peramban ini.'"></video>
      <p class="mt-4">{{ playing.description }}</p>
      <p role="alert" class="danger">{{ error }}</p>
    </DialogPanel>
    <DialogPanel v-if="upload" title="Unggah video" :busy="busy" @close="reset">
      <form class="space-y-4" @submit.prevent="send">
        <label class="block">Judul<input class="field" name="title" required maxlength="255" /></label>
        <label class="block">Deskripsi<textarea class="field" name="description" rows="3"></textarea></label>
        <label class="block">Video MP4, MOV, atau OGG (maks. 50 MB)<input class="field" type="file" name="video_file" required accept=".mp4,.mov,.ogg,.ogv"/></label>
        <label class="block">Sampul opsional (maks. 10 MB)<input class="field" type="file" name="thumbnail_file" accept="image/jpeg,image/png,image/webp" @change="thumbnail"/></label>
        <img v-if="preview" :src="preview" class="w-44 rounded-lg" alt="Pratinjau video"/>
        <p class="danger" role="alert" v-if="error">{{ error }}</p>
        <button class="primary" :disabled="busy">{{ busy ? 'Mengunggah ' + progress + '%' : 'Unggah' }}</button>
      </form>
    </DialogPanel>
    <DialogPanel v-if="remove" title="Hapus video?" :busy="busy" @close="reset">
      <p>{{ remove.title }}</p><p class="danger" role="alert">{{ error }}</p>
      <div class="flex gap-3 mt-4"><button class="secondary" @click="reset" :disabled="busy">Batal</button><button class="primary" @click="destroy" :disabled="busy">Hapus</button></div>
    </DialogPanel>
  </section>
</template>
<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue'
import axios from 'axios'
import { authState } from '../authState'
import { mediaPath, dateLabel } from '../editorial'
import CoverImage from './CoverImage.vue'
import Icon from './Icon.vue'
import DialogPanel from './DialogPanel.vue'
defineProps({ compact: Boolean })
const videos = ref([]), loading = ref(true), failed = ref(false)
const upload = ref(false), busy = ref(false), error = ref(''), progress = ref(0)
const playing = ref(null), remove = ref(null), preview = ref('')
async function load() {
  loading.value = true
  try {
    videos.value = (await axios.get('/videos')).data
    failed.value = false
  } catch { failed.value = true }
  finally { loading.value = false }
}
function thumbnail(event) {
  if (preview.value) URL.revokeObjectURL(preview.value)
  const file = event.target.files[0]
  preview.value = file ? URL.createObjectURL(file) : ''
}
function reset() {
  if (preview.value) URL.revokeObjectURL(preview.value)
  preview.value = error.value = ''
  progress.value = 0
  upload.value = false
  remove.value = null
}
function play(video) { error.value = ''; playing.value = video }
async function view() {
  const item = playing.value
  try { item.views = (await axios.post('/videos/' + item.id + '/view')).data.views } catch { /* Playback can continue. */ }
}
async function send(event) {
  const body = new FormData(event.target)
  if (body.get('video_file').size > 52428800 || body.get('thumbnail_file').size > 10485760) {
    error.value = 'Ukuran berkas melebihi batas.'
    return
  }
  if (!body.get('thumbnail_file').size) body.delete('thumbnail_file')
  busy.value = true
  try {
    await axios.post('/admin/videos', body, { onUploadProgress: e => { progress.value = Math.round((e.progress || 0) * 100) } })
    reset()
    await load()
  } catch (e) { error.value = e.response?.data?.message || 'Video gagal diunggah.' }
  finally { busy.value = false }
}
async function destroy() {
  busy.value = true
  try {
    await axios.delete('/admin/videos/' + remove.value.id)
    videos.value = videos.value.filter(v => v.id !== remove.value.id)
    reset()
  } catch { error.value = 'Video gagal dihapus.' }
  finally { busy.value = false }
}
onMounted(load)
onBeforeUnmount(reset)
</script>
