<template>
  <section class="account-pane">
    <div class="account-art">
      <CoverImage :src="picture" eager/>
      <div><span>TeknoNalar</span><h2>{{ admin ? 'Ruang redaksi' : 'Teknologi dalam perspektif.' }}</h2></div>
    </div>
    <div class="account-body">
      <header class="page-intro">
        <h1>{{ heading }}</h1>
        <p>{{ explanation }}</p>
      </header>
      <p v-if="admin && route.query.denied" role="alert" class="danger mb-4">Portal hanya tersedia untuk Editor, Admin, dan Owner.</p>
      <p v-if="admin && route.query.unavailable" role="alert" class="danger mb-4">Akses belum dapat diperiksa. <RouterLink class="text-link" to="/admin">Coba lagi</RouterLink></p>
      <form @submit.prevent="submit" class="account-form">
        <label v-if="step === 'register'">Nama lengkap
          <input class="field" v-model.trim="name" placeholder="Nama Anda" autocomplete="name" required maxlength="255">
        </label>
        <label v-if="step !== 'verify' && step !== 'reset'">Email
          <input class="field" v-model.trim="email" type="email" autocomplete="email" placeholder="nama@email.com" required maxlength="255">
        </label>
        <label v-if="step === 'verify' || step === 'reset'">Kode verifikasi
          <input class="field text-center tracking-widest" inputmode="numeric" autocomplete="one-time-code" v-model.trim="code" maxlength="6" pattern="[0-9]{6}" placeholder="000000" required>
        </label>
        <div v-if="['login','register','reset','admin'].includes(step)">
          <label for="password">{{ step === 'reset' ? 'Kata sandi baru' : 'Kata sandi' }}</label>
          <div class="password-wrap">
            <input id="password" class="field" v-model="password" :type="visible ? 'text' : 'password'" :autocomplete="creating ? 'new-password' : 'current-password'" required placeholder="Masukkan kata sandi">
            <button type="button" class="icon-button" @click="visible = !visible" :aria-label="visible ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" :aria-pressed="visible"><Icon name="eye" :size="18"/></button>
          </div>
          <p v-if="creating" class="text-muted text-sm mt-1">Minimal 8 karakter, dengan huruf besar, huruf kecil, angka, dan simbol.</p>
        </div>
        <label v-if="creating">Konfirmasi kata sandi
          <input class="field" :type="visible ? 'text' : 'password'" autocomplete="new-password" v-model="confirmation" required placeholder="Ulangi kata sandi">
        </label>
        <RouterLink v-if="step === 'login' || step === 'admin'" class="text-link justify-self-end text-sm font-semibold" to="/forgot-password">Lupa kata sandi?</RouterLink>
        <p v-if="error" role="alert" class="danger text-sm">{{ error }}</p>
        <p v-if="notice" role="status" class="text-link text-sm">{{ notice }}</p>
        <button :disabled="busy" class="primary">{{ busy ? 'Memproses…' : action }}</button>
        <button v-if="step === 'verify'" type="button" class="text-link text-sm" :disabled="busy || remaining > 0" @click="resend">
          Kirim ulang kode {{ remaining > 0 ? '(' + remaining + ' dtk)' : '' }}
        </button>
        <button v-if="['login','register','admin'].includes(step)" type="button" class="secondary" :disabled="busy" @click="google">
          <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
            <path fill="#4285f4" d="M22.6 12.2q0-1.1-.2-2H12v4.1h6a5.4 5.4 0 0 1-2.2 3.3v2.8h3.6c2.1-2 3.2-4.7 3.2-8.2Z"/>
            <path fill="#34a853" d="M12 23q4.5 0 7.4-2.6l-3.6-2.8a6.6 6.6 0 0 1-10-3.5H2.1v2.8A11 11 0 0 0 12 23Z"/>
            <path fill="#fbbc05" d="M5.8 14.1a7 7 0 0 1 0-4.2V7.1H2.1a11 11 0 0 0 0 9.8Z"/>
            <path fill="#ea4335" d="M12 5.4c1.6 0 3.1.5 4.3 1.7l3.2-3.2A11 11 0 0 0 2.1 7.1l3.7 2.8A6.6 6.6 0 0 1 12 5.4Z"/>
          </svg>Lanjutkan dengan Google
        </button>
      </form>
      <p class="mt-6 text-muted text-sm text-center">
        <template v-if="step === 'login'">Belum punya akun? <RouterLink class="text-link font-semibold" :to="{path:'/register',query:route.query}">Daftar</RouterLink></template>
        <button v-else-if="step === 'verify' && mode === 'login'" class="text-link font-semibold" @click="step = 'login'; error = notice = ''">Kembali ke halaman masuk</button>
        <RouterLink v-else class="text-link font-semibold" :to="{path:'/login',query:route.query}">Kembali ke halaman masuk</RouterLink>
      </p>
    </div>
  </section>
</template>
<script setup>
import { computed, onBeforeUnmount, ref } from 'vue'
import axios from 'axios'
import { useRoute, useRouter } from 'vue-router'
import { authState } from '../authState'
import CoverImage from './CoverImage.vue'
import Icon from './Icon.vue'
const props = defineProps({ mode: { type: String, default: 'login' } })
const route = useRoute(), router = useRouter()
const step = ref(props.mode)
const admin = props.mode === 'admin'
const picture = admin ? '/editorial/server.webp' : props.mode === 'register' ? '/editorial/kode.webp' : '/editorial/fiber.webp'
const creating = computed(() => ['register','reset'].includes(step.value))
const name = ref(''), email = ref(''), password = ref(''), confirmation = ref(''), code = ref('')
const busy = ref(false), visible = ref(false), error = ref(''), notice = ref(''), remaining = ref(0)
const heading = computed(() => ({login:'Selamat datang kembali', admin:'Masuk admin', register:'Buat akun', forgot:'Lupa kata sandi?', reset:'Atur kata sandi baru', verify:'Verifikasi email'})[step.value])
const action = computed(() => ({login:'Masuk',admin:'Masuk ke redaksi',register:'Daftar',forgot:'Kirim kode',reset:'Simpan kata sandi',verify:'Verifikasi'})[step.value])
const explanation = computed(() => ({
  login:'Masuk untuk menulis artikel dan ikut berdiskusi.', admin:'Gunakan akun pengelola TeknoNalar.',
  register:'Bergabung untuk menulis dan berdiskusi di TeknoNalar.',forgot:'Masukkan email akun Anda untuk menerima kode pemulihan.',
  reset:'Masukkan kode enam digit untuk ' + email.value + '.', verify:'Masukkan kode enam digit dari email ' + email.value + '.'
})[step.value])
let timer
function cooldown() {
  clearInterval(timer)
  remaining.value = 60
  timer = setInterval(() => { if (--remaining.value <= 0) clearInterval(timer) }, 1000)
}
onBeforeUnmount(() => clearInterval(timer))
const redirect = computed(() => /^\/(?![\\/])/.test(String(route.query.redirect || '')) ? String(route.query.redirect) : '/')
async function google() {
  if (busy.value) return
  error.value = notice.value = ''
  busy.value = true
  try {
    const { data } = await axios.get('/auth/google')
    sessionStorage.setItem('tn-return', admin && redirect.value === '/' ? '/admin' : redirect.value)
    window.location.assign(data.url)
  } catch (e) {
    error.value = e.response?.data?.message || 'Login Google gagal dimulai. Silakan coba lagi atau masuk dengan email.'
  }
  finally { busy.value = false }
}
async function resend() {
  busy.value = true
  error.value = notice.value = ''
  try {
    await axios.post('/auth/resend-otp', { email: email.value })
    cooldown()
    notice.value = 'Kode baru telah dikirim.'
  } catch (e) { error.value = e.response?.data?.message || 'Kode gagal dikirim.' }
  finally { busy.value = false }
}
async function submit() {
  if (busy.value) return
  error.value = notice.value = ''
  if (creating.value) {
    if (password.value !== confirmation.value) { error.value = 'Konfirmasi kata sandi tidak cocok.'; return }
    if (password.value.length < 8 || !/[A-Z]/.test(password.value) || !/[a-z]/.test(password.value) || !/[0-9]/.test(password.value) || !/[^a-zA-Z0-9\s]/.test(password.value)) {
      error.value = 'Kata sandi belum memenuhi persyaratan.'; return
    }
  }
  busy.value = true
  const credentials = { email: email.value, password: password.value }
  try {
    if (step.value === 'register') {
      await axios.post('/auth/register', { ...credentials, name: name.value, password_confirmation: confirmation.value })
      step.value = 'verify'
      password.value = confirmation.value = ''
      cooldown()
    } else if (step.value === 'forgot') {
      const { data } = await axios.post('/auth/forgot-password', { email: email.value })
      step.value = 'reset'
      notice.value = data.message
    } else if (step.value === 'reset') {
      await axios.post('/auth/reset-password', { ...credentials, code: code.value, password_confirmation: confirmation.value })
      password.value = confirmation.value = code.value = ''
      step.value = 'login'
      notice.value = 'Kata sandi sudah diubah. Silakan masuk.'
    } else {
      const { data } = step.value === 'verify'
        ? await axios.post('/auth/verify-otp', { email: email.value, code: code.value })
        : await axios.post('/auth/login', credentials)
      if (admin && !data.user.is_admin && data.user.role !== 'editor') { error.value = 'Akun ini tidak memiliki akses admin.'; return }
      authState.login(data.access_token, data.user, data.user.is_admin, data.is_super_admin)
      router.replace(admin && redirect.value === '/' ? '/admin' : redirect.value)
    }
  } catch (e) {
    const data = e.response?.data
    if (data?.needs_verification) {
      step.value = 'verify'
      notice.value = 'Email belum terverifikasi. Gunakan kirim ulang jika kode sebelumnya sudah kedaluwarsa.'
    } else if (e.response?.status === 422 && data?.errors?.email && step.value === 'register') {
      error.value = 'Periksa alamat email atau masuk jika akun sudah terdaftar.'
    } else {
      error.value = e.response?.status < 500 && data?.message || 'Permintaan gagal. Silakan coba lagi.'
    }
  } finally { busy.value = false }
}
</script>
<style scoped>
.account-pane { max-width: 940px; display: grid; grid-template-columns: .9fr 1.1fr; border: 1px solid var(--border-color); border-radius: 20px; overflow: hidden; margin: 3vh auto; box-shadow: var(--shadow); background: var(--bg-card); }
.account-art { position: relative; background: #060f22; color: white; display: flex; align-items: end; }
.account-art img,.account-art:after { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.account-art:after { content: ''; background: linear-gradient(transparent 30%,#06122bec); }
.account-art div { z-index: 1; padding: 40px; }
.account-art span { font-weight: 650; }
.account-art h2 { font-size: 2.2rem; margin-top: 12px; }
.account-body { padding: clamp(26px, 4vw, 52px); }
.account-body h1 { font-size: 1.9rem; }
.account-form { display: grid; gap: 16px; }
.account-form label { font-weight: 600; font-size: .91rem; }
.account-form input { margin-top: 6px; }
.password-wrap { position: relative; }
.password-wrap input { padding-right: 48px; }
.password-wrap button { position: absolute; right: 5px; top: 10px; }
@media(max-width: 790px) {
  .account-pane { display: block; max-width: 490px; margin-block: 0; }
  .account-art { display: none; }
  .account-body h1 { font-size: 1.6rem; }
}
</style>
