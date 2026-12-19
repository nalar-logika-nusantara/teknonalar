<template>
  <Workspace v-bind="state" @load="load" :title="review ? 'Verifikasi Artikel' : 'Artikel Saya'"
             :subtitle="review ? 'Tinjau naskah dan berikan masukan kepada penulis.' : 'Kelola naskah dan pantau status penerbitannya.'">
    <template #actions>
      <select v-if="review" v-model="status" class="field" aria-label="Status artikel" @change="load(1)">
        <option value="pending">Menunggu verifikasi</option><option value="published">Diterbitkan</option><option value="rejected">Ditolak</option><option value="all">Semua status</option>
      </select>
      <RouterLink v-else class="primary" to="/articles/new"><Icon name="write" :size="17"/>Tulis artikel</RouterLink>
    </template>
    <div class="flex flex-wrap gap-4 mb-5 items-center" v-if="notice" role="status">
      <p>{{ notice }}</p><button v-if="removed" class="text-link" :disabled="busy" @click="restore">Pulihkan</button>
    </div>
    <div v-if="!items.length" class="empty">
      <Icon name="write" :size="32"/><h2>{{ review ? 'Tidak ada naskah dengan status ini' : 'Belum ada artikel' }}</h2>
      <p>{{ review ? 'Pilih status lain untuk melihat naskah yang sudah ditinjau.' : 'Tulis artikel pertama Anda untuk mengisi daftar ini.' }}</p>
    </div>
    <div v-else class="manage-list">
      <article v-for="item in items" :key="item.id" class="manage-row">
        <CoverImage :src="item.image_url" :category="item.category"/>
        <div class="info">
          <h2><button v-if="review" class="text-left" @click="open(item)">{{ item.title }}</button><RouterLink v-else :to="'/articles/' + item.id">{{ item.title }}</RouterLink></h2>
          <p><b v-if="review && item.user?.role === 'vip'" class="text-link">VIP · </b>{{ review ? item.user?.name + ' · ' : '' }}{{ item.category }} · {{ dateLabel(item.created_at,true) }}</p>
          <p v-if="item.feedback || item.rejection_reason" class="mt-2">Catatan redaksi — {{ item.feedback || item.rejection_reason }}</p>
        </div>
        <span class="status-tag" :class="item.status">{{ labels[item.status] }}</span>
        <div class="manage-actions">
          <RouterLink v-if="!review || authState.isAdmin" :to="'/articles/' + item.id + '/edit'" class="secondary">Edit</RouterLink>
          <button v-if="review" class="primary" @click="open(item)">Tinjau</button>
          <button v-else @click="open(item)" class="secondary danger">Hapus</button>
        </div>
      </article>
    </div>
  </Workspace>
  <DialogPanel v-if="selected" :title="review ? 'Tinjau artikel' : 'Hapus artikel?'" :busy="busy" @close="selected = null">
    <h3 class="text-xl mb-4">{{ selected.title }}</h3>
    <template v-if="review">
      <p class="text-sm text-muted mb-4">{{ selected.user?.name }} · {{ selected.category }}</p>
      <CoverImage :src="selected.image_url" :category="selected.category" class="rounded-xl w-full" eager/>
      <p class="whitespace-pre-wrap text-secondary my-5">{{ selected.content }}</p>
      <details class="mb-5 text-sm text-muted">
        <summary>Riwayat perubahan</summary>
        <p v-if="logStatus">{{ logStatus }}</p>
        <p v-for="log in logs" :key="log.id">{{ dateLabel(log.created_at,true) }} · {{ log.user?.name }} · {{ log.action }}</p>
      </details>
      <p v-if="selfReview" class="text-muted">Naskah Anda harus ditinjau oleh pengelola lain.</p>
      <label class="block" v-else-if="selected.status === 'pending'">Catatan redaksi
        <textarea class="field mt-2" v-model="feedback" rows="3" maxlength="255" placeholder="Wajib diisi jika artikel ditolak"></textarea>
      </label>
    </template>
    <p v-else>Artikel tidak akan muncul lagi di daftar bacaan.</p>
    <p role="alert" class="danger mt-4" v-if="error">{{ error }}</p>
    <div class="flex gap-3 justify-end flex-wrap mt-5">
      <button :disabled="busy" class="secondary" @click="selected = null">{{ review ? 'Tutup' : 'Batal' }}</button>
      <template v-if="review && !selfReview && selected.status === 'pending'">
        <button :disabled="busy" class="secondary" @click="decide('reject')">Tolak</button>
        <button :disabled="busy" class="primary" @click="decide('approve')">Terbitkan</button>
      </template>
      <button v-if="!review" class="primary" :disabled="busy" @click="decide('remove')">Hapus</button>
    </div>
  </DialogPanel>
</template>
<script setup>
import { useRoute } from 'vue-router'
import { authState } from '../authState'
import { ref, computed, watch, onBeforeUnmount, onMounted } from 'vue'
import axios from 'axios'
import Icon from './Icon.vue'
import Workspace from './Workspace.vue'
import DialogPanel from './DialogPanel.vue'
import CoverImage from './CoverImage.vue'
import { dateLabel } from '../editorial'
import { useListing } from '../composables/useListing'
const props = defineProps({ review: Boolean })
const labels = { pending:'Menunggu verifikasi', published:'Diterbitkan', rejected:'Ditolak', draft:'Draf' }
const status = ref('pending')
const { items, state, load } = useListing(() => props.review ? '/admin/pending-articles?status=' + status.value : '/my-articles')
const selected = ref(null), feedback = ref(''), logs = ref([]), logStatus = ref('')
const notice = ref(''), error = ref(''), busy = ref(false), removed = ref(null)
const route = useRoute()
const selfReview = computed(() => authState.user?.role === 'editor' && selected.value?.user_id === authState.user?.id)
if (props.review && route.query.id) {
  watch(items, rows => {
    const article = rows.find(item => item.id === Number(route.query.id))
    if (article) open(article)
    else notice.value = 'Naskah ini sudah berpindah dari antrean awal.'
  }, { once: true })
}
let timer
onMounted(() => {
  if (props.review) timer = setInterval(() => {
    if (!document.hidden && !selected.value && !state.loading) load(state.page,true)
  }, 60000)
})
onBeforeUnmount(() => clearInterval(timer))
async function open(item) {
  selected.value = item
  feedback.value = error.value = notice.value = ''
  if (!props.review) return
  logs.value = []
  logStatus.value = 'Memuat…'
  try {
    const { data } = await axios.get('/articles/' + item.id + '/logs')
    if (selected.value?.id !== item.id) return
    logs.value = data
    logStatus.value = data.length ? '' : 'Belum ada riwayat.'
  } catch { logStatus.value = 'Riwayat tidak dapat dimuat.' }
}
async function decide(action) {
  if (action === 'reject' && !feedback.value.trim()) { error.value = 'Tuliskan alasan penolakan untuk penulis.'; return }
  busy.value = true
  try {
    const id = selected.value.id
    if (action === 'remove') {
      await axios.delete('/articles/' + id)
      removed.value = id
    } else {
      const payload = action === 'reject' ? {reason:feedback.value} : {feedback:feedback.value}
      await axios.post('/admin/articles/' + id + '/' + action,payload)
    }
    notice.value = {remove:'Artikel dihapus.',approve:'Artikel diterbitkan.',reject:'Artikel ditolak.'}[action]
    selected.value = null
    await load(state.page)
  } catch { error.value = 'Perubahan belum tersimpan. Coba lagi.' }
  finally { busy.value = false }
}
async function restore() {
  busy.value = true
  try {
    await axios.post('/articles/' + removed.value + '/restore')
    removed.value = null
    notice.value = 'Artikel berhasil dipulihkan.'
    await load(1)
  } catch { notice.value = 'Artikel belum bisa dipulihkan.' }
  finally { busy.value = false }
}
</script>
