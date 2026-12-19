<template>
  <section class="subscribe" :class="{ standalone }">
    <div class="mail-icon"><Icon name="mail" :size="30"/></div>
    <div>
      <component :is="standalone ? 'h1' : 'h2'">Newsletter TeknoNalar</component>
      <p v-if="success" role="status">Langganan aktif untuk {{ authState.user?.email }}.</p>
      <p v-else>Terima artikel terbaru langsung di kotak masuk Anda.</p>
      <p v-if="error" role="alert">{{ error }}</p>
    </div>
    <button v-if="authState.isAuth && !success" @click="subscribe" :disabled="busy" class="primary">{{ busy ? 'Memproses…' : 'Berlangganan' }}</button>
    <RouterLink v-else-if="!success" to="/login?redirect=/newsletter" class="primary">Masuk untuk berlangganan</RouterLink>
  </section>
</template>
<script setup>
import { ref } from 'vue'
import axios from 'axios'
import Icon from './Icon.vue'
import { authState } from '../authState'
defineProps({ standalone: Boolean })
const busy = ref(false)
const success = ref(false)
const error = ref('')
async function subscribe() {
  busy.value = true
  error.value = ''
  try {
    await axios.post('/subscribe')
    success.value = true
  } catch {
    error.value = 'Langganan belum tersimpan. Silakan coba lagi.'
  } finally {
    busy.value = false
  }
}
</script>
