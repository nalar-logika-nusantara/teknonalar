<template>
  <a href="#main" class="skip">Lewati navigasi</a>
  <header class="masthead" ref="header" @keydown.esc="closeMenus" @focusout="leaveHeader">
    <div class="wrap topbar">
      <Brand @click="closeMenus" />
      <nav class="main-nav" aria-label="Utama">
        <RouterLink to="/" :class="{ active: route.path === '/' && !route.query.category }">Beranda</RouterLink>
        <RouterLink to="/news" :class="{ active: route.path === '/news' }">Berita</RouterLink>
        <div class="nav-pop">
          <button :class="{ active: !!route.query.category && route.path !== '/news' }" @click="toggle('categories')" :aria-expanded="panel === 'categories'">
            Kategori <Icon name="down" :size="15" />
          </button>
          <div class="popover" v-if="panel === 'categories'">
            <RouterLink v-for="topic in topics" :key="topic" :to="{ path: '/', query: { category: topic } }" @click="closeMenus">{{ topic }}</RouterLink>
          </div>
        </div>
        <RouterLink to="/video" :class="{ active: route.path === '/video' }">Video</RouterLink>
        <RouterLink to="/about" :class="{ active: route.path === '/about' }">Tentang</RouterLink>
      </nav>
      <div class="top-actions">
        <button ref="searchTrigger" class="icon-button" aria-label="Cari artikel" title="Cari artikel (/)" @click="openSearch" :aria-expanded="panel === 'search'"><Icon name="search" :size="22" /></button>
        <RouterLink class="icon-button saved-link" to="/tersimpan" aria-label="Artikel tersimpan" title="Artikel tersimpan"><Icon name="bookmark" :filled="route.path === '/tersimpan'" /></RouterLink>
        <button class="icon-button" :aria-label="dark ? 'Mode terang' : 'Mode gelap'" @click="toggleTheme"><Icon :name="dark ? 'sun' : 'moon'" /></button>
        <template v-if="authState.isAuth">
          <NotificationDropdown @click="closeMenus" />
          <button class="initial" @click="toggle('account')" aria-label="Menu akun" :aria-expanded="panel === 'account'">{{ authState.user?.name?.[0]?.toUpperCase() || 'T' }}</button>
        </template>
        <RouterLink v-else to="/login" class="primary enter"><Icon name="user" :size="17"/>Masuk</RouterLink>
        <button class="icon-button hamburger" aria-label="Menu utama" :aria-expanded="panel === 'nav'" @click="toggle('nav')"><Icon :name="panel === 'nav' ? 'close' : 'menu'" :size="23"/></button>
      </div>
      <nav class="popover account" v-if="panel === 'account' || panel === 'nav'" aria-label="Menu tambahan" @click="closeMenus">
        <template v-if="panel === 'nav'">
          <RouterLink to="/">Beranda</RouterLink>
          <RouterLink to="/news">Berita</RouterLink>
          <RouterLink to="/terpopuler">Terpopuler</RouterLink>
          <RouterLink to="/video">Video</RouterLink>
          <RouterLink to="/about">Tentang</RouterLink>
          <RouterLink to="/newsletter">Newsletter</RouterLink>
          <RouterLink to="/tersimpan">Artikel tersimpan</RouterLink>
          <strong>Kategori</strong>
          <RouterLink v-for="topic in topics" :key="topic" :to="{path: '/', query: { category: topic }}">{{ topic }}</RouterLink>
        </template>
        <template v-if="authState.isAuth">
          <strong>{{ authState.user?.name }} · {{ roleNames[authState.user?.role] || 'Member' }}</strong>
          <RouterLink v-if="authState.canReview" to="/admin" class="text-link">Portal admin</RouterLink>
          <RouterLink to="/articles/new">Tulis artikel</RouterLink>
          <RouterLink to="/my-articles">Artikel saya</RouterLink>
          <button class="danger" @click="confirmExit = true">Keluar</button>
        </template>
        <RouterLink v-else to="/login">Masuk</RouterLink>
      </nav>
    </div>
    <SearchPanel v-if="panel === 'search'" @close="closeSearch" @navigate="closeMenus" />
  </header>
  <main id="main" class="wrap" tabindex="-1">
    <PortalHeader v-if="route.meta.review || route.meta.requiresAdmin" />
    <RouterView v-slot="{ Component }">
    <component :is="Component" :key="route.path" />
    </RouterView>
  </main>
  <footer class="site-footer">
    <div class="wrap">
      <div class="footer-grid">
        <div><Brand/><p>Berita, analisis, dan panduan untuk memahami teknologi sehari-hari.</p></div>
        <div>
          <h2>Kategori</h2>
          <RouterLink v-for="topic in topics" :key="topic" :to="{path: '/', query: {category: topic}}">{{ topic }}</RouterLink>
        </div>
        <div>
          <h2>TeknoNalar</h2>
          <RouterLink to="/about">Tentang kami</RouterLink>
          <RouterLink to="/newsletter">Newsletter</RouterLink>
          <RouterLink to="/articles/new">Tulis artikel</RouterLink>
          <RouterLink v-if="authState.canReview" to="/admin">Portal admin</RouterLink>
          <RouterLink v-else to="/admin-login">Masuk admin</RouterLink>
        </div>
        <div>
          <h2>Ikuti kami</h2>
          <a href="https://www.instagram.com/tekno.nalar/" target="_blank" rel="noopener noreferrer">Instagram</a>
          <a href="https://www.tiktok.com/@t3kno.nalar" target="_blank" rel="noopener noreferrer">TikTok</a>
          <a href="https://discord.gg/ZWdqkPSby4" target="_blank" rel="noopener noreferrer">Discord</a>
        </div>
      </div>
      <p class="copyright">© {{ new Date().getFullYear() }} TeknoNalar</p>
    </div>
  </footer>
  <div role="status" aria-live="polite">
    <div class="save-notice" v-if="bookmarkNotice" @pointerenter="pauseNotice" @pointerleave="startNotice" @focusin="pauseNotice" @focusout="startNotice">
      <Icon name="bookmark" :filled="!bookmarkNotice.removed" :size="18"/>
      <span>{{ bookmarkNotice.removed ? 'Dihapus dari tersimpan' : 'Artikel disimpan' }}{{ bookmarkNotice.persisted ? '' : ' untuk sesi ini' }}</span>
      <button v-if="bookmarkNotice.removed || bookmarkNotice.previous.length >= 100" @click="undoBookmark">Urungkan</button>
      <RouterLink v-else to="/tersimpan">Lihat</RouterLink>
      <button class="icon-button" aria-label="Tutup pemberitahuan" @click="bookmarkNotice = null"><Icon name="close" :size="17"/></button>
    </div>
  </div>
  <ConfirmationModal :show="confirmExit" title="Keluar dari TeknoNalar?" message="Anda bisa masuk lagi kapan saja." @confirm="logout" @cancel="confirmExit = false" />
</template>

<script setup>
import axios from 'axios'
import { ref, watch, nextTick, defineAsyncComponent, onMounted, onBeforeUnmount } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import Brand from './Brand.vue'
import Icon from './Icon.vue'
import SearchPanel from './SearchPanel.vue'
import ConfirmationModal from './ConfirmationModal.vue'
import { roleNames } from '../portal'
import { topics, bookmarkNotice, undoBookmark } from '../editorial'
import { authState } from '../authState'
const PortalHeader = defineAsyncComponent(() => import('./PortalHeader.vue'))
const NotificationDropdown = defineAsyncComponent(() => import('./NotificationDropdown.vue'))
const route = useRoute()
const router = useRouter()
const header = ref(null)
const panel = ref('')
const searchTrigger = ref(null)
const dark = ref(localStorage.getItem('theme') === 'dark')
const confirmExit = ref(false)
let noticeTimer
const pauseNotice = () => clearTimeout(noticeTimer)
const startNotice = () => {
  pauseNotice()
  if (bookmarkNotice.value) noticeTimer = setTimeout(() => { bookmarkNotice.value = null }, 6000)
}
watch(bookmarkNotice, startNotice)
watch(dark, value => document.documentElement.classList.toggle('dark', value), { immediate: true })
const toggleTheme = () => {
  dark.value = !dark.value
  localStorage.setItem('theme', dark.value ? 'dark' : 'light')
}
const closeMenus = () => { panel.value = '' }
const toggle = name => {
  panel.value = panel.value === name ? '' : name
  if (panel.value === 'account') authState.refresh().catch(() => {})
}
function leaveHeader(event) {
  if (event.relatedTarget && !header.value?.contains(event.relatedTarget)) closeMenus()
}
const outside = event => { if (!header.value?.contains(event.target)) closeMenus() }
const openSearch = () => toggle('search')
const closeSearch = () => {
  closeMenus()
  nextTick(() => searchTrigger.value?.focus())
}
const shortcut = event => {
  if (event.key === 'Escape') closeMenus()
  if (event.key === '/' && !event.ctrlKey && !event.metaKey && !event.altKey &&
      !event.target.closest('input, textarea, select, [contenteditable], dialog')) {
    event.preventDefault()
    openSearch()
  }
}
onMounted(() => {
  document.addEventListener('pointerdown', outside)
  document.addEventListener('keydown', shortcut)
})
onBeforeUnmount(() => {
  pauseNotice()
  document.removeEventListener('pointerdown', outside)
  document.removeEventListener('keydown', shortcut)
})
watch(() => route.fullPath, () => { closeMenus(); bookmarkNotice.value = null })
const logout = async () => {
  confirmExit.value = false
  try { await axios.post('/auth/logout') } catch { /* Local sign-out still works offline. */ }
  authState.logout()
  router.replace('/')
}
</script>
