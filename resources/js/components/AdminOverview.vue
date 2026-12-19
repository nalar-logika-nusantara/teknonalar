<template>
  <div v-if="error" class="empty" role="alert">
    <p>Ringkasan belum dapat dimuat.</p><button class="secondary" @click="load">Coba lagi</button>
  </div>
  <div v-else-if="!data" class="skeleton h-64" role="status" aria-label="Memuat ringkasan"></div>
  <template v-else>
    <dl class="metrics portal-panel">
      <div v-for="metric in metrics" :key="metric.key">
        <Icon :name="metric.icon" :size="27" />
        <dt>{{ metric.label }}</dt><dd>{{ data[metric.key].toLocaleString('id-ID') }}</dd>
      </div>
    </dl>
    <div class="portal-columns">
      <section class="portal-panel">
        <header>
          <h2>Antrean redaksi</h2>
          <RouterLink to="/admin/pending-articles">Lihat semua <Icon name="right" :size="15"/></RouterLink>
        </header>
        <p class="queue-clear" v-if="!data.queue.length"><Icon name="check" :size="18"/>Semua naskah sudah ditinjau.</p>
        <h3 v-if="!data.queue.length && data.latest.length" class="recent-label">Artikel terbit terbaru</h3>
        <RouterLink v-for="article in data.queue.length ? data.queue : data.latest" :key="article.id"
          :to="data.queue.length ? {path:'/admin/pending-articles', query:{id:article.id}} : '/articles/' + article.id" class="queue-item">
          <CoverImage :src="article.image_url" :preview="article.preview_url" :category="article.category" />
          <div>
            <span>{{ article.category }}</span>
            <h3>{{ article.title }}</h3>
            <p>{{ article.user?.name }} <b v-if="article.user?.role === 'vip'">· VIP</b></p>
          </div>
          <Icon name="right" :size="18"/>
        </RouterLink>
      </section>
      <section class="portal-panel" v-if="authState.isAdmin">
        <header><h2>Aktivitas terbaru</h2><RouterLink to="/admin/activity">Lihat semua <Icon name="right" :size="15"/></RouterLink></header>
        <ActivityList :items="data.activity" compact />
      </section>
      <section v-else class="portal-panel">
        <header><h2>Hasil tinjauan hari ini</h2></header>
        <p class="py-4">Diterbitkan · {{ data.approved_today }}</p>
        <p>Ditolak · {{ data.rejected_today }}</p>
      </section>
    </div>
  </template>
</template>
<script setup>
import { computed, ref, onMounted } from 'vue'
import axios from 'axios'
import Icon from './Icon.vue'
import CoverImage from './CoverImage.vue'
import ActivityList from './ActivityList.vue'
import { authState } from '../authState'
const data = ref(null)
const error = ref(false)
const metrics = computed(() => [
  {key:'users', label:'Pengguna', icon:'users'},
  {key:'published', label:'Artikel terbit', icon:'document'},
  {key:'pending', label:'Menunggu tinjauan', icon:'layers'},
  {key:'comments', label:'Komentar', icon:'chat'}
].filter(metric => data.value[metric.key] != null))
async function load() {
  error.value = false
  try {
    const result = await axios.get('/admin/overview')
    data.value = result.data
  } catch { error.value = true }
}
onMounted(load)
</script>
