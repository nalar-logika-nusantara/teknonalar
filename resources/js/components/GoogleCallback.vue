<template>
  <section class="empty" role="status">
    <h1>{{ error ? 'Gagal masuk dengan Google' : 'Memverifikasi akun…' }}</h1>
    <p v-if="error">{{ error }}</p>
    <RouterLink v-if="error" :to="loginLink" class="secondary">Kembali ke halaman masuk</RouterLink>
  </section>
</template>
<script setup>
import axios from 'axios'
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { authState } from '../authState'
const route = useRoute(), router = useRouter()
const error = ref('')
const loginLink = ref({ path: '/login' })
onMounted(async () => {
  const { code, state, error: googleError } = route.query
  const savedTarget = sessionStorage.getItem('tn-return')
  sessionStorage.removeItem('tn-return')
  const target = savedTarget && /^\/(?![\\/])/.test(savedTarget) ? savedTarget : null
  if (target) loginLink.value.query = { redirect: target }

  if (Object.keys(route.query).length) await router.replace({ query: {} })
  if (googleError) {
    error.value = googleError === 'access_denied' ? 'Login Google dibatalkan.' : 'Google menolak permintaan login. Silakan coba lagi.'
    return
  }
  if (typeof code !== 'string' || !code || typeof state !== 'string' || !state) {
    error.value = 'Kode atau sesi login Google tidak tersedia. Silakan mulai lagi.'
    return
  }

  try {
    const { data } = await axios.post('/auth/google/callback', { code, state })
    authState.login(data.access_token, data.user, data.user.is_admin, data.is_super_admin)
    await router.replace(target ?? (data.user.is_admin || data.user.role === 'editor' ? '/admin' : '/'))
  } catch (e) {
    error.value = e.response?.status === 419
      ? 'Sesi login Google tidak valid atau sudah berakhir. Silakan mulai lagi.'
      : e.response?.data?.message || 'Login Google gagal. Silakan coba lagi.'
  }
})
</script>
